<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\ThresholdSetting;
use App\Services\AnalitikService;
use App\Services\PenruService;
use Carbon\Carbon;
use Database\Seeders\AccountSeeder;
use Database\Seeders\ThresholdSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Route;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class EndToEndBlackboxTest extends TestCase
{
    use RefreshDatabase;

    private AdminAccount $admin;
    private MahasiswaAccount $mahasiswa;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(AccountSeeder::class);
        $this->seed(ThresholdSettingSeeder::class);

        Config::set('services.ai_service.url', 'http://127.0.0.1:8001');
        Config::set('services.ai_service.token', 'test-secret-token');
        Config::set('services.ai_service.timeout', 2);

        $this->admin = AdminAccount::firstOrFail();
        $this->mahasiswa = MahasiswaAccount::firstOrFail();

        $this->room = Room::create([
            'nama_ruangan' => 'GU 702',
            'kapasitas' => 40,
            'lokasi' => 'Gedung Utama Lantai 7',
            'status' => 'tersedia',
        ]);
    }

    public function test_bb01_landing_page_berbahasa_indonesia_dan_bebas_pii(): void
    {
        $response = $this->get(route('landing'));

        $response->assertOk()
            ->assertSee('Smart Space')
            ->assertDontSee('Peminjam PENRU');
    }

    public function test_bb02_login_admin_dan_mahasiswa_dengan_kredensial_valid(): void
    {
        $this->post(route('admin.login.store'), [
            'email' => $this->admin->email,
            'password' => 'admin12345',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin, 'admin');

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->post(route('mahasiswa.login.store'), [
            'nim' => $this->mahasiswa->nim,
            'password' => 'password123',
        ])->assertRedirect(route('mahasiswa.home'));

        $this->assertAuthenticatedAs($this->mahasiswa, 'mahasiswa');
    }

    public function test_bb03_rate_limiter_login_memblokir_percobaan_ke_enam(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.store'), [
                'email' => $this->admin->email,
                'password' => 'salah-total',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post(route('admin.login.store'), [
            'email' => $this->admin->email,
            'password' => 'salah-total',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            session('errors')->first('email')
        );
    }

    public function test_bb04_isolasi_multi_guard_admin_dan_mahasiswa(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('mahasiswa.home'))->assertRedirect(route('mahasiswa.login'));

        $this->actingAs($this->mahasiswa, 'mahasiswa')
            ->get(route('admin.dashboard'))
            ->assertStatus(302)
            ->assertRedirect(route('admin.login'));

        $this->actingAs($this->mahasiswa, 'mahasiswa')
            ->get('/admin')
            ->assertStatus(302)
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($this->mahasiswa, 'mahasiswa')
            ->get(route('admin.thresholds.index'))
            ->assertStatus(302)
            ->assertRedirect(route('admin.login'));

        auth('mahasiswa')->logout();

        $this->actingAs($this->admin, 'admin')
            ->get(route('mahasiswa.home'))
            ->assertRedirect(route('mahasiswa.login'));
    }

    public function test_bb05_proteksi_hapus_ruangan_yang_memiliki_jadwal(): void
    {
        Schedule::create([
            'room_id' => $this->room->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'mata_kuliah' => 'Basis Data',
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.rooms.destroy', $this->room));

        $response->assertRedirect();
        $this->assertDatabaseHas('rooms', ['id' => $this->room->id]);
    }

    public function test_bb06_validasi_bentrok_jadwal_dan_boundary_slot_10_menit(): void
    {
        Schedule::create([
            'room_id' => $this->room->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'mata_kuliah' => 'Pemrograman Web',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.schedules.store'), [
                'room_id' => $this->room->id,
                'hari' => 'Senin',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'mata_kuliah' => 'Jadwal Bentrok',
            ])
            ->assertSessionHasErrors('jam_mulai');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.schedules.store'), [
                'room_id' => $this->room->id,
                'hari' => 'Senin',
                'jam_mulai' => '16:30',
                'jam_selesai' => '17:30',
                'mata_kuliah' => 'Jadwal Melewati Jeda',
            ])
            ->assertSessionHasErrors('jam_mulai');

        $xlsxPath = $this->buatBerkasXlsxSementara([
            ['Ruangan', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Mata Kuliah', 'Kelas', 'Dosen', 'Shift'],
            ['GU 702', 'Selasa', '17:05', '18:00', 'Kelas Jeda Invalid', 'IF-3A', 'Dosen A', 'Malam'],
            ['GU 702', 'Selasa', '16:30', '17:30', 'Kelas Melewati Jeda', 'IF-3B', 'Dosen A', 'Malam'],
        ]);

        try {
            $file = new UploadedFile($xlsxPath, 'invalid-slot.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

            $this->actingAs($this->admin, 'admin')
                ->post(route('admin.schedules.import.preview'), ['berkas_xlsx' => $file])
                ->assertRedirect();

            $pratinjau = session('impor_jadwal_pratinjau');
            $this->assertNotNull($pratinjau);
            $this->assertSame(0, $pratinjau['jumlah_valid']);
            $this->assertSame(2, $pratinjau['jumlah_tidak_valid']);
        } finally {
            @unlink($xlsxPath);
        }
    }

    public function test_bb07_impor_xlsx_campuran_valid_dan_invalid_hanya_simpan_baris_valid(): void
    {
        $xlsxPath = $this->buatBerkasXlsxSementara([
            ['Ruangan', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Mata Kuliah', 'Kelas', 'Dosen', 'Shift'],
            ['GU 702', 'Rabu', '08:00', '10:00', 'Rekayasa Perangkat Lunak', 'IF-4A', 'Dosen B', 'Pagi'],
            ['RUANG-TIDAK-ADA', 'Rabu', '10:00', '12:00', 'Matkul Invalid', 'IF-4B', 'Dosen C', 'Pagi'],
        ]);

        try {
            $file = new UploadedFile($xlsxPath, 'campuran.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

            $this->actingAs($this->admin, 'admin')
                ->post(route('admin.schedules.import.preview'), ['berkas_xlsx' => $file])
                ->assertRedirect();

            $pratinjau = session('impor_jadwal_pratinjau');
            $this->assertSame(1, $pratinjau['jumlah_valid']);
            $this->assertSame(1, $pratinjau['jumlah_tidak_valid']);

            $this->actingAs($this->admin, 'admin')
                ->post(route('admin.schedules.import.store'))
                ->assertRedirect();

            $this->assertDatabaseHas('schedules', [
                'room_id' => $this->room->id,
                'hari' => 'Rabu',
                'mata_kuliah' => 'Rekayasa Perangkat Lunak',
            ]);
            $this->assertDatabaseMissing('schedules', [
                'mata_kuliah' => 'Matkul Invalid',
            ]);
        } finally {
            @unlink($xlsxPath);
        }
    }

    public function test_bb08_dan_bb09_pembaruan_threshold_settings_terbaca_dinamis(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.thresholds.update'), [
                'empty_min_occupied_minutes' => 30,
                'outside_schedule_min_minutes' => 40,
                'utilization_low_max' => 35,
                'utilization_medium_max' => 75,
                'utilization_high_min' => 75,
            ])
            ->assertRedirect(route('admin.thresholds.index'));

        $this->assertDatabaseHas('threshold_settings', [
            'key' => 'empty_min_occupied_minutes',
            'value' => '30',
            'updated_by' => "{$this->admin->nama} ({$this->admin->email})",
        ]);

        $ambang = app(AnalitikService::class)->ambilSemuaAmbangAktif();
        $this->assertSame(30, $ambang['empty_min_occupied_minutes']);
        $this->assertSame(40, $ambang['outside_schedule_min_minutes']);
        $this->assertEquals(35, $ambang['utilization_low_max']);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('30 menit')
            ->assertSee('40 menit');
    }

    public function test_bb10_konteks_penru_tampil_tanpa_kebocoran_pii(): void
    {
        $tanggal = Carbon::now('Asia/Jakarta')->toDateString();

        $penruMock = $this->mock(PenruService::class);
        $penruMock->shouldReceive('cariPeminjamanSah')
            ->andReturn([
                'kode_peminjaman' => 'PENRU-2026-0099',
                'keperluan' => 'Rapat Koordinasi Himpunan',
                'status_peminjaman' => 'Disetujui',
                'sumber_data' => 'fallback_lokal',
            ]);

        DB::table('classification_results')->insert([
            'room_id' => $this->room->id,
            'schedule_id' => null,
            'tanggal' => $tanggal,
            'waktu_mulai' => '13:00:00',
            'waktu_selesai' => '14:00:00',
            'status' => 'dipakai_di_luar_jadwal',
            'menit_terjadwal' => 0,
            'menit_terpakai' => 50,
            'utilisasi_pct' => null,
            'rule_id' => 'R03',
            'penjelasan' => 'Ruang dipakai di luar jadwal selama 50 menit.',
            'computed_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard', ['periode' => 'harian', 'tanggal_mulai' => $tanggal]));

        $response->assertOk()
            ->assertSee('Terdaftar di PENRU: Rapat Koordinasi Himpunan')
            ->assertDontSee('3312590001');
    }

    public function test_bb11_simulasi_okupansi_dan_dashboard_di_bawah_5_detik(): void
    {
        Process::fake([
            '*' => Process::result(
                output: json_encode([
                    'tanggal' => '2026-12-16',
                    'slot_diproses' => ['2026-12-16 09:00:00'],
                    'slot_diabaikan' => false,
                    'jumlah_baris' => 10,
                    'durasi_tulis_ms' => 25.0,
                ]),
                exitCode: 0,
            ),
        ]);

        $mulai = microtime(true);

        $this->artisan('smartspace:simulasi-okupansi', [
            '--tanggal' => '2026-12-16',
            '--slot' => '09:00',
            '--seed' => 3003,
            '--jumlah-slot' => 1,
            '--ukur-dashboard' => true,
        ])
            ->expectsOutputToContain('batas NFR-01: 5000 ms')
            ->assertExitCode(0);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard', ['periode' => 'harian', 'tanggal_mulai' => '2026-12-16']))
            ->assertOk();

        $durasiDetik = microtime(true) - $mulai;
        $this->assertLessThan(5.0, $durasiDetik, 'Total siklus E2E melebihi batas NFR-01 (5 detik).');
    }

    public function test_bb12_graceful_fallback_saat_ai_service_tidak_dapat_dijangkau(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.dashboard.klasifikasi-ulang'), [
                'periode' => 'harian',
                'tanggal_mulai' => now('Asia/Jakarta')->toDateString(),
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('ai_warning');
        $response->assertSessionHas('status_type', 'error');
    }

    public function test_bb13_unduhan_template_excel_resmi_berhasil(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.schedules.import.template'));

        $response->assertOk();
        $contentDisposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('template-jadwal-smartspace.xlsx', $contentDisposition);
    }

    public function test_bb14_mahasiswa_melihat_status_ketersediaan_ruang_tanpa_pii(): void
    {
        Schedule::create([
            'room_id' => $this->room->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'mata_kuliah' => 'Kecerdasan Buatan',
            'dosen' => 'Dosen Rahasia PII',
        ]);

        $response = $this->actingAs($this->mahasiswa, 'mahasiswa')
            ->get(route('mahasiswa.home'));

        $response->assertOk()
            ->assertSee('GU 702')
            ->assertDontSee('Dosen Rahasia PII');
    }

    public function test_bb14b_mahasiswa_fallback_slot_okupansi_terbaru_saat_slot_ini_kosong(): void
    {
        $waktuUji = Carbon::parse('2026-12-21 10:30:00', 'Asia/Jakarta');
        Carbon::setTestNow($waktuUji);

        try {
            DB::table('occupancy_logs')->insert([
                'room_id' => $this->room->id,
                'slot_mulai' => '2026-12-21 10:00:00',
                'is_occupied' => true,
                'created_at' => now(),
            ]);

            $layanan = app(\App\Services\StatusRuangService::class);
            $hasil = $layanan->daftar(Carbon::now('Asia/Jakarta'));
            $baris = $hasil['ruang']->firstWhere('id', $this->room->id);

            $this->assertNotNull($baris);
            $this->assertSame('terisi', $baris['status']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_bb15_halaman_error_404_dan_403_berbahasa_indonesia(): void
    {
        $this->get('/halaman-yang-tidak-pernah-ada-xyz')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan');

        Route::middleware('web')->get('/_test-403-e2e', function () {
            abort(403);
        });

        $this->get('/_test-403-e2e')
            ->assertForbidden()
            ->assertSee('Akses Ditolak');
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function buatBerkasXlsxSementara(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'e2e_xlsx_') . '.xlsx';
        $writer = new Writer();
        $writer->openToFile($path);

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return $path;
    }
}
