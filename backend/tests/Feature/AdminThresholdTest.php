<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use App\Models\Room;
use App\Models\ThresholdSetting;
use Database\Seeders\AccountSeeder;
use Database\Seeders\ThresholdSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminThresholdTest extends TestCase
{
    use RefreshDatabase;

    private AdminAccount $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(AccountSeeder::class);
        $this->seed(ThresholdSettingSeeder::class);

        $this->admin = AdminAccount::firstOrFail();
    }

    public function test_threshold_routes_require_admin_guard(): void
    {
        $this->get(route('admin.thresholds.index'))
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.thresholds.update'), [
            'empty_min_occupied_minutes' => 20,
            'outside_schedule_min_minutes' => 30,
            'utilization_low_max' => 40,
            'utilization_medium_max' => 80,
        ])->assertRedirect(route('admin.login'));

        $mahasiswa = MahasiswaAccount::firstOrFail();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get(route('admin.thresholds.index'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->put(route('admin.thresholds.update'), [
                'empty_min_occupied_minutes' => 20,
                'outside_schedule_min_minutes' => 30,
                'utilization_low_max' => 40,
                'utilization_medium_max' => 80,
            ])->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_thresholds_page_with_database_values(): void
    {
        ThresholdSetting::where('key', 'empty_min_occupied_minutes')->update(['value' => '30']);
        ThresholdSetting::where('key', 'outside_schedule_min_minutes')->update(['value' => '40']);
        ThresholdSetting::where('key', 'utilization_low_max')->update(['value' => '35']);
        ThresholdSetting::where('key', 'utilization_medium_max')->update(['value' => '75']);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.thresholds.index'))
            ->assertOk();

        $response->assertSee('Pengaturan Ambang Batas')
            ->assertSee('Ambang Klasifikasi Status Sesi (Menit)')
            ->assertSee('Batas Kategori Utilisasi Ruangan (%)')
            ->assertSee('bg-[#F5F0E9] px-4 py-3', false)
            ->assertSee('bg-[#112250] font-display text-sm font-semibold text-white', false)
            ->assertSee('asumsi tim, menunggu validasi manpro')
            ->assertSee('Kembalikan Nilai Acuan Awal')
            ->assertSee('Simpan Perubahan')
            ->assertSee('emptyMin: 30', false)
            ->assertSee('outsideMin: 40', false)
            ->assertSee('lowMax: 35', false)
            ->assertSee('mediumMax: 75', false)
            ->assertSee('<dialog', false)
            ->assertSee('id="confirm-restore-defaults"', false);
    }

    public function test_admin_can_update_thresholds_and_records_audit_metadata_without_mutating_history(): void
    {
        $room = Room::create([
            'nama_ruangan' => 'Ruang Teori 101',
            'kapasitas' => 40,
            'lokasi' => 'Gedung Utama Lantai 1',
            'status' => 'tersedia',
        ]);

        DB::table('classification_results')->insert([
            'room_id' => $room->id,
            'schedule_id' => null,
            'tanggal' => '2026-10-05',
            'waktu_mulai' => '18:00:00',
            'waktu_selesai' => '19:00:00',
            'status' => 'dipakai_di_luar_jadwal',
            'menit_terjadwal' => 0,
            'menit_terpakai' => 60,
            'utilisasi_pct' => null,
            'rule_id' => 'R3',
            'penjelasan' => 'Data historis sebelum perubahan ambang.',
            'computed_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->put(route('admin.thresholds.update'), [
                'empty_min_occupied_minutes' => 20,
                'outside_schedule_min_minutes' => 50,
                'utilization_low_max' => 30,
                'utilization_medium_max' => 75,
            ]);

        $response->assertRedirect(route('admin.thresholds.index'))
            ->assertSessionHas('status', fn (string $msg): bool => str_contains($msg, 'Pengaturan ambang batas berhasil disimpan'));

        $expectedUpdater = "{$this->admin->nama} ({$this->admin->email})";

        $this->assertDatabaseHas('threshold_settings', [
            'key' => 'empty_min_occupied_minutes',
            'value' => '20',
            'updated_by' => $expectedUpdater,
        ]);
        $this->assertDatabaseHas('threshold_settings', [
            'key' => 'outside_schedule_min_minutes',
            'value' => '50',
            'updated_by' => $expectedUpdater,
        ]);
        $this->assertDatabaseHas('threshold_settings', ['key' => 'utilization_low_max', 'value' => '30']);
        $this->assertDatabaseHas('threshold_settings', ['key' => 'utilization_medium_min', 'value' => '31']);
        $this->assertDatabaseHas('threshold_settings', ['key' => 'utilization_medium_max', 'value' => '75']);
        $this->assertDatabaseHas('threshold_settings', ['key' => 'utilization_high_min', 'value' => '76']);

        // Pastikan baris historis classification_results tidak disentuh.
        $this->assertDatabaseHas('classification_results', [
            'room_id' => $room->id,
            'penjelasan' => 'Data historis sebelum perubahan ambang.',
        ]);

        // Pastikan halaman menampilkan informasi pembaru & waktu WIB.
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.thresholds.index'))
            ->assertOk()
            ->assertSee('Terakhir diperbarui')
            ->assertSee($expectedUpdater)
            ->assertSee('WIB');
    }

    public function test_update_rejects_non_multiple_of_10_minutes_and_invalid_ranges_with_indonesian_messages(): void
    {
        // 1. Durasi bukan kelipatan 10 menit (15 dan 25)
        $responseNotMultiple = $this->actingAs($this->admin, 'admin')
            ->from(route('admin.thresholds.index'))
            ->put(route('admin.thresholds.update'), [
                'empty_min_occupied_minutes' => 15,
                'outside_schedule_min_minutes' => 25,
                'utilization_low_max' => 40,
                'utilization_medium_max' => 80,
            ]);

        $responseNotMultiple->assertRedirect(route('admin.thresholds.index'))
            ->assertSessionHasErrors([
                'empty_min_occupied_minutes',
                'outside_schedule_min_minutes',
            ]);
        $this->assertStringContainsString(
            'kelipatan 10 menit',
            session('errors')->first('empty_min_occupied_minutes')
        );
        $this->assertStringContainsString(
            'kelipatan 10 menit',
            session('errors')->first('outside_schedule_min_minutes')
        );

        // 2. Batas sedang <= batas rendah
        $responseOverlap = $this->actingAs($this->admin, 'admin')
            ->from(route('admin.thresholds.index'))
            ->put(route('admin.thresholds.update'), [
                'empty_min_occupied_minutes' => 20,
                'outside_schedule_min_minutes' => 30,
                'utilization_low_max' => 60,
                'utilization_medium_max' => 60,
            ]);

        $responseOverlap->assertRedirect(route('admin.thresholds.index'))
            ->assertSessionHasErrors('utilization_medium_max');
        $this->assertStringContainsString(
            'lebih besar dari batas atas kategori Rendah',
            session('errors')->first('utilization_medium_max')
        );

        // 3. Nilai di bawah minimal dan di atas batas maksimal
        $responseOutOfBounds = $this->actingAs($this->admin, 'admin')
            ->from(route('admin.thresholds.index'))
            ->put(route('admin.thresholds.update'), [
                'empty_min_occupied_minutes' => 0,
                'outside_schedule_min_minutes' => 250,
                'utilization_low_max' => 99,
                'utilization_medium_max' => 100,
            ]);

        $responseOutOfBounds->assertRedirect(route('admin.thresholds.index'))
            ->assertSessionHasErrors([
                'empty_min_occupied_minutes',
                'outside_schedule_min_minutes',
                'utilization_low_max',
                'utilization_medium_max',
            ]);

        $this->assertStringContainsString('minimal 10 menit', session('errors')->first('empty_min_occupied_minutes'));
        $this->assertStringContainsString('maksimal 180 menit', session('errors')->first('outside_schedule_min_minutes'));
        $this->assertStringContainsString('maksimal 98%', session('errors')->first('utilization_low_max'));
        $this->assertStringContainsString('maksimal 99%', session('errors')->first('utilization_medium_max'));
    }

    public function test_default_ambang_di_config_selaras_dengan_generator_params_python(): void
    {
        $paramsPath = base_path('../ai-service/app/generator/params.py');
        $this->assertFileExists($paramsPath);

        $isiParams = file_get_contents($paramsPath);
        $this->assertIsString($isiParams);

        preg_match('/empty_min_occupied_minutes:\s*int\s*=\s*(\d+)/', $isiParams, $emptyMatch);
        preg_match('/outside_schedule_min_minutes:\s*int\s*=\s*(\d+)/', $isiParams, $outsideMatch);
        preg_match('/DEFAULT_START_DATE:\s*str\s*=\s*"([^"]+)"/', $isiParams, $startMatch);
        preg_match('/DEFAULT_END_DATE:\s*str\s*=\s*"([^"]+)"/', $isiParams, $endMatch);

        $this->assertSame((int) $emptyMatch[1], config('smartspace.ambang_default.empty_min_occupied_minutes'));
        $this->assertSame((int) $outsideMatch[1], config('smartspace.ambang_default.outside_schedule_min_minutes'));
        $this->assertSame($startMatch[1], config('smartspace.semester.mulai'));
        $this->assertSame($endMatch[1], config('smartspace.semester.selesai'));
    }
}
