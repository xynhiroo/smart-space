<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\Room;
use App\Services\PenruService;
use App\Support\StatusRuangan;
use Carbon\Carbon;
use Database\Seeders\AccountSeeder;
use Database\Seeders\ThresholdSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PenruIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private string $tempFallbackPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(AccountSeeder::class);
        $this->seed(ThresholdSettingSeeder::class);

        $this->tempFallbackPath = storage_path('framework/testing/penru_clean_test.json');
        if (! is_dir(dirname($this->tempFallbackPath))) {
            mkdir(dirname($this->tempFallbackPath), 0777, true);
        }

        Config::set('services.penru', [
            'mode' => 'hybrid',
            'api_url' => 'https://peminjaman.polibatam.ac.id/api/dummy/v1',
            'api_token' => 'sanctum-test-token-123',
            'dummy_sandbox' => 'sandbox-alpha',
            'timeout' => 5,
            'fallback_file' => $this->tempFallbackPath,
        ]);
    }

    protected function tearDown(): void
    {
        if (is_file($this->tempFallbackPath)) {
            @unlink($this->tempFallbackPath);
        }

        parent::tearDown();
    }

    public function test_api_sanctum_penru_menghapus_pii_dan_menormalkan_ruang_serta_jam(): void
    {
        Http::fake([
            'https://peminjaman.polibatam.ac.id/api/dummy/v1/loans*' => Http::response([
                'data' => [
                    [
                        'kode_peminjaman' => '11738',
                        'tanggal' => '2026-08-31',
                        'kode_ruangan' => 'GU.706',
                        'jam_mulai' => '07.50',
                        'jam_selesai' => '18.00',
                        'status_peminjaman' => 'Selesai',
                        'keperluan' => 'Persiapan KMIPN 2026',
                        'nama_peminjam' => 'Siti Fatimah',
                        'nim' => '3312401111',
                        'nik' => '2171000001',
                        'no_hp' => '081234567890',
                        'daftar_pengguna_ruangan' => '[1] 3312401111 - Siti Fatimah',
                    ],
                    [
                        'kode_peminjaman' => '11740',
                        'tanggal' => '2026-08-31',
                        'kode_ruangan' => 'TA.XI.5B',
                        'jam_mulai' => '18.00',
                        'jam_selesai' => '20.30',
                        'status_peminjaman' => 'Peminjaman Expired',
                        'keperluan' => 'Harus Diabaikan',
                    ],
                ],
            ], 200),
        ]);

        $service = new PenruService();
        $match = $service->cariPeminjamanSah('GU 706', '2026-08-31', '09:00:00', '10:30:00');

        $this->assertNotNull($match);
        $this->assertSame('11738', $match['kode_peminjaman']);
        $this->assertSame('Persiapan KMIPN 2026', $match['keperluan']);
        $this->assertSame('Selesai', $match['status_peminjaman']);
        $this->assertSame('api', $match['sumber_data']);
        $this->assertSame(
            ['kode_peminjaman', 'keperluan', 'status_peminjaman', 'sumber_data'],
            array_keys($match)
        );

        // Pastikan transaksi Expired diabaikan
        $expiredMatch = $service->cariPeminjamanSah('TA 11.5A', '2026-08-31', '18:30:00', '19:30:00');
        $this->assertNull($expiredMatch);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://peminjaman.polibatam.ac.id/api/dummy/v1/loans'
                && $request->hasHeader('Authorization', 'Bearer sanctum-test-token-123')
                && $request->hasHeader('Accept', 'application/json')
                && $request->hasHeader('X-Dummy-Sandbox', 'sandbox-alpha');
        });
    }

    public function test_fallback_otomatis_ke_json_lokal_saat_api_gagal_atau_offline(): void
    {
        file_put_contents($this->tempFallbackPath, json_encode([
            [
                'kode_peminjaman' => '9001',
                'tanggal' => '2026-09-02',
                'room_code' => 'TA 10.3',
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '16:00:00',
                'status_peminjaman' => 'Disetujui PIC',
                'keperluan' => 'Workshop Jaringan',
                'nama_peminjam' => 'Rahasia Mahasiswa',
            ],
        ], JSON_THROW_ON_ERROR));

        Http::fake([
            'https://peminjaman.polibatam.ac.id/api/dummy/v1/loans*' => function (): void {
                throw new ConnectionException('Connection timed out');
            },
        ]);

        $service = new PenruService();
        $match = $service->cariPeminjamanSah('TA 10.3', '2026-09-02', '14:00:00', '15:00:00');

        $this->assertNotNull($match);
        $this->assertSame('9001', $match['kode_peminjaman']);
        $this->assertSame('Workshop Jaringan', $match['keperluan']);
        $this->assertSame('file', $match['sumber_data']);
    }

    public function test_dashboard_admin_menampilkan_keterangan_penru_tanpa_pii(): void
    {
        $admin = AdminAccount::firstOrFail();

        $roomTerdaftar = Room::create([
            'nama_ruangan' => 'GU 706',
            'kapasitas' => 30,
            'lokasi' => 'Gedung Utama Lantai 7',
            'status' => 'tersedia',
        ]);

        $roomTanpaIzin = Room::create([
            'nama_ruangan' => 'GU 704',
            'kapasitas' => 30,
            'lokasi' => 'Gedung Utama Lantai 7',
            'status' => 'tersedia',
        ]);

        $tanggal = Carbon::today()->format('Y-m-d');

        $now = now();

        DB::table('classification_results')->insert([
            [
                'room_id' => $roomTerdaftar->id,
                'schedule_id' => null,
                'tanggal' => $tanggal,
                'waktu_mulai' => '09:00:00',
                'waktu_selesai' => '11:00:00',
                'status' => StatusRuangan::DIPAKAI_DI_LUAR_JADWAL,
                'menit_terjadwal' => 0,
                'menit_terpakai' => 120,
                'utilisasi_pct' => null,
                'rule_id' => 'R3',
                'penjelasan' => 'Terdeteksi pemakaian 120 menit di luar jadwal resmi.',
                'computed_at' => $now,
            ],
            [
                'room_id' => $roomTanpaIzin->id,
                'schedule_id' => null,
                'tanggal' => $tanggal,
                'waktu_mulai' => '13:00:00',
                'waktu_selesai' => '14:00:00',
                'status' => StatusRuangan::DIPAKAI_DI_LUAR_JADWAL,
                'menit_terjadwal' => 0,
                'menit_terpakai' => 60,
                'utilisasi_pct' => null,
                'rule_id' => 'R3',
                'penjelasan' => 'Terdeteksi pemakaian 60 menit di luar jadwal resmi.',
                'computed_at' => $now,
            ],
        ]);

        Http::fake([
            'https://peminjaman.polibatam.ac.id/api/dummy/v1/loans*' => Http::response([
                'data' => [
                    [
                        'kode_peminjaman' => '11738',
                        'tanggal' => $tanggal,
                        'kode_ruangan' => 'GU.706',
                        'jam_mulai' => '07.50',
                        'jam_selesai' => '18.00',
                        'status_peminjaman' => 'Selesai',
                        'keperluan' => 'Persiapan Lomba KMIPN',
                        'nama_peminjam' => 'Nama Mahasiswa Rahasia',
                        'nim' => '3312409999',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk();

        $response->assertSee('Terdaftar di PENRU: Persiapan Lomba KMIPN')
            ->assertSee('Tidak tercatat di PENRU (penggunaan tanpa peminjaman)');

        $content = $response->getContent();
        $this->assertStringNotContainsString('Nama Mahasiswa Rahasia', $content);
        $this->assertStringNotContainsString('3312409999', $content);
    }

    public function test_penru_service_memproses_skema_nyata_dummy_v1_tanpa_pii(): void
    {
        Http::fake([
            'https://peminjaman.polibatam.ac.id/api/dummy/v1/loans*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 101,
                        'loan_date' => '2026-12-23',
                        'start_time' => '08.40',
                        'end_time' => '10.20',
                        'status' => 5,
                        'status_label' => 'Disetujui',
                        'activity_name' => 'Sprint Review PBL Smart Lab',
                        'lectures_nik' => '19880999',
                        'student_id' => '4342201001',
                        'student_name' => 'Nama Rahasia Dummy',
                        'student_email' => 'rahasia@students.polibatam.ac.id',
                        'room' => [
                            'id' => 1,
                            'code' => 'TA.X.3',
                            'name' => 'Lab Multimedia',
                        ],
                    ],
                ],
                'meta' => [
                    'current_page' => 1,
                    'per_page' => 100,
                    'last_page' => 1,
                    'total' => 1,
                ],
            ], 200),
        ]);

        $service = new PenruService();
        $match = $service->cariPeminjamanSah('TA 10.3', '2026-12-23', '09:00:00', '10:00:00');

        $this->assertNotNull($match);
        $this->assertSame('101', $match['kode_peminjaman']);
        $this->assertSame('Sprint Review PBL Smart Lab', $match['keperluan']);
        $this->assertSame('Disetujui', $match['status_peminjaman']);
        $this->assertSame('api', $match['sumber_data']);
        $this->assertSame(
            ['kode_peminjaman', 'keperluan', 'status_peminjaman', 'sumber_data'],
            array_keys($match)
        );
    }
}
