<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\Room;
use App\Models\Schedule;
use Database\Seeders\ThresholdSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class SimulasiOkupansiBerjalanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(ThresholdSettingSeeder::class);
    }

    public function test_artisan_simulasi_okupansi_memanggil_modul_python_dan_mengukur_nfr_01(): void
    {
        Process::fake([
            '*' => Process::result(
                output: json_encode([
                    'tanggal' => '2026-10-12',
                    'slot_diproses' => ['2026-10-12 08:00:00'],
                    'slot_diabaikan' => false,
                    'jumlah_baris' => 12,
                    'durasi_tulis_ms' => 18.4,
                ]),
                exitCode: 0,
            ),
        ]);

        $this->artisan('smartspace:simulasi-okupansi', [
            '--tanggal' => '2026-10-12',
            '--slot' => '08:00',
            '--seed' => 3003,
            '--jumlah-slot' => 1,
            '--ukur-dashboard' => true,
        ])
            ->expectsOutputToContain('batas NFR-01: 5000 ms')
            ->assertExitCode(0);

        Process::assertRan(function ($process): bool {
            $cmd = is_array($process->command) ? implode(' ', $process->command) : (string) $process->command;

            return str_contains($cmd, 'app.generator.simulasi_berjalan')
                && str_contains($cmd, '--tanggal 2026-10-12')
                && str_contains($cmd, '--slot 08:00')
                && str_contains($cmd, '--seed 3003');
        });
    }

    public function test_data_okupansi_dan_klasifikasi_baru_terbaca_di_dashboard_kurang_dari_5_detik(): void
    {
        $admin = AdminAccount::create([
            'nama' => 'Admin NFR',
            'email' => 'admin.nfr@smartspace.polibatam.ac.id',
            'password_hash' => Hash::make('password-uji-123'),
        ]);

        $room = Room::create([
            'nama_ruangan' => 'GU 702',
            'kapasitas' => 30,
            'status' => 'tersedia',
        ]);

        $schedule = Schedule::create([
            'room_id' => $room->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'mata_kuliah' => 'Simulasi NFR-01',
        ]);

        $mulaiNs = hrtime(true);

        // Simulasikan slot okupansi masuk ke occupancy_logs + hasil klasifikasi terbaru
        DB::table('occupancy_logs')->insert([
            'room_id' => $room->id,
            'slot_mulai' => '2026-10-12 08:00:00',
            'is_occupied' => true,
            'source' => 'dummy',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('classification_results')->insert([
            'room_id' => $room->id,
            'schedule_id' => $schedule->id,
            'tanggal' => '2026-10-12',
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'status' => 'sesuai_jadwal',
            'menit_terjadwal' => 120,
            'menit_terpakai' => 120,
            'utilisasi_pct' => 100.00,
            'rule_id' => 'R01',
            'penjelasan' => 'Ruang terisi selama simulasi NFR-01.',
            'computed_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard', [
                'periode' => 'kustom',
                'tanggal_mulai' => '2026-10-12',
                'tanggal_selesai' => '2026-10-12',
            ]));

        $latensiMs = (hrtime(true) - $mulaiNs) / 1_000_000;

        $response->assertOk()->assertSee('GU 702');
        $this->assertLessThan(5000.0, $latensiMs, "Latensi dashboard melebihi batas NFR-01 (5000 ms): {$latensiMs} ms");
    }
}
