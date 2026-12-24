<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use App\Models\Room;
use App\Models\Schedule;
use App\Services\LaporanService;
use Database\Seeders\AccountSeeder;
use Database\Seeders\ThresholdSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LaporanPdfTest extends TestCase
{
    use RefreshDatabase;

    private const POLA_INSIGHT = 'http://127.0.0.1:8001/insights*';

    private AdminAccount $admin;

    private Room $roomA;

    private Room $roomB;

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
        $this->roomA = Room::create(['nama_ruangan' => 'GU 702', 'kapasitas' => 40, 'lokasi' => 'Gedung Uji Lantai 7', 'status' => 'tersedia']);
        $this->roomB = Room::create(['nama_ruangan' => 'Lab Jaringan', 'kapasitas' => 30, 'lokasi' => 'Gedung Uji Lantai 2', 'status' => 'tersedia']);

        $jadwalA = Schedule::create([
            'room_id' => $this->roomA->id, 'hari' => 'Senin', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00',
            'mata_kuliah' => 'Mata Kuliah Uji 1', 'dosen' => 'Dosen Karangan Satu',
        ]);
        $jadwalB = Schedule::create([
            'room_id' => $this->roomB->id, 'hari' => 'Senin', 'jam_mulai' => '10:00:00', 'jam_selesai' => '12:00:00',
            'mata_kuliah' => 'Mata Kuliah Uji 2', 'dosen' => 'Dosen Karangan Dua',
        ]);

        $this->hasil($this->roomA, $jadwalA, 'sesuai_jadwal', 120, 110, 'R01', 'Sesi sesuai jadwal uji.', '08:00:00', '10:00:00');
        $this->hasil($this->roomB, $jadwalB, 'kosong_meski_terjadwal', 120, 10, 'R02', 'Sesi kosong uji.', '10:00:00', '12:00:00');
        $this->hasil($this->roomB, null, 'dipakai_di_luar_jadwal', 0, 60, 'R03', 'Pemakaian luar jadwal uji.', '19:00:00', '20:00:00', '2026-10-06');
    }

    public function test_unduh_pdf_menghasilkan_berkas_pdf_valid(): void
    {
        Http::fake([self::POLA_INSIGHT => Http::response($this->isiInsight(), 200)]);

        $respons = $this->actingAs($this->admin, 'admin')->get($this->urlUnduh());

        $respons->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $respons->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'laporan-smart-space-2026-10-05-sd-2026-10-09.pdf',
            (string) $respons->headers->get('Content-Disposition')
        );
        $this->assertStringStartsWith('%PDF-', (string) $respons->getContent());
    }

    public function test_tampilan_pdf_memuat_isi_wajib_dan_tanpa_nama_dosen(): void
    {
        Http::fake([self::POLA_INSIGHT => Http::response($this->isiInsight(), 200)]);

        $laporan = app(LaporanService::class)->susun('kustom', '2026-10-05', '2026-10-09', null);
        $html = view('admin.reports.pdf', ['laporan' => $laporan])->render();

        foreach ([
            'Laporan Pemanfaatan Ruang Smart Space', 'Data simulasi', 'Semua ruang',
            'GU 702', 'Lab Jaringan', 'Ringkasan otomatis uji.', 'Sesi kosong uji.',
            'Pemakaian luar jadwal uji.', 'Sesuai jadwal', 'Kosong meski terjadwal', 'Dipakai di luar jadwal',
            'Tinggi', 'Rendah',
            '1. Sesi Sesuai Jadwal (R01)',
            '2. Sesi Kosong Meski Terjadwal (R02)',
            '3. Pemakaian di Luar Jadwal (R03)',
            'Terpakai / Terjadwal (menit)',
            'page-break',
            'TOTAL',
        ] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertStringNotContainsString('Dosen Karangan', $html);
        $this->assertStringNotContainsString('Sesi sesuai jadwal uji.', $html);
    }

    public function test_pdf_satu_ruang_terfilter_dan_tidak_memanggil_layanan_ai(): void
    {
        Http::fake();

        $laporan = app(LaporanService::class)->susun('kustom', '2026-10-05', '2026-10-09', $this->roomB->id);
        $html = view('admin.reports.pdf', ['laporan' => $laporan])->render();

        Http::assertNothingSent();
        $this->assertStringContainsString('Lab Jaringan', $html);
        $this->assertStringNotContainsString('GU 702', $html);
        $this->assertStringContainsString('Ringkasan otomatis hanya tersedia untuk laporan seluruh ruang.', $html);
    }

    public function test_pdf_tetap_jadi_saat_layanan_ai_mati(): void
    {
        Http::fake([
            self::POLA_INSIGHT => function () {
                throw new ConnectionException('Connection refused');
            },
        ]);

        $respons = $this->actingAs($this->admin, 'admin')->get($this->urlUnduh());

        $respons->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $respons->getContent());
    }

    public function test_pdf_menghormati_pilihan_isi_laporan(): void
    {
        Http::fake();

        $laporan = app(LaporanService::class)->susun(
            'kustom',
            '2026-10-05',
            '2026-10-09',
            [$this->roomB->id],
            ['ringkasan_utilisasi', 'pemakaian_luar_jadwal']
        );
        $html = view('admin.reports.pdf', ['laporan' => $laporan])->render();

        Http::assertNothingSent();
        $this->assertStringContainsString('Ringkasan Status', $html);
        $this->assertStringContainsString('Pemakaian di Luar Jadwal', $html);
        $this->assertStringNotContainsString('Utilisasi per Ruang', $html);
        $this->assertStringNotContainsString('Kesimpulan Analisis', $html);
    }

    public function test_pdf_periode_tanpa_data_ditolak_dan_tamu_serta_mahasiswa_ditolak(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->getJson($this->urlUnduh(['tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-11-05']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('periode');

        $this->app['auth']->forgetGuards();
        $this->get($this->urlUnduh())->assertRedirect(route('admin.login'));

        $mahasiswa = MahasiswaAccount::firstOrFail();
        $this->actingAs($mahasiswa, 'mahasiswa')->get($this->urlUnduh())->assertRedirect(route('admin.login'));
    }

    /**
     * @param  array<string, mixed>  $tambahan
     */
    private function urlUnduh(array $tambahan = []): string
    {
        return route('admin.reports.download', array_merge([
            'periode' => 'kustom',
            'tanggal_mulai' => '2026-10-05',
            'tanggal_selesai' => '2026-10-09',
            'format' => 'pdf',
        ], $tambahan));
    }

    /**
     * @return array<string, mixed>
     */
    private function isiInsight(): array
    {
        return [
            'ringkasan_utama' => 'Ringkasan otomatis uji.',
            'sorotan_utilisasi' => 'Sorotan utilisasi uji.',
            'pola_sesi_kosong' => 'Pola sesi kosong uji.',
            'episode_luar_jadwal' => 'Episode luar jadwal uji.',
            'catatan_keterbatasan' => 'Seluruh angka berasal dari data simulasi uji.',
        ];
    }

    private function hasil(Room $room, ?Schedule $jadwal, string $status, int $terjadwal, int $terpakai, string $aturan, string $penjelasan, string $mulai, string $selesai, string $tanggal = '2026-10-05'): void
    {
        DB::table('classification_results')->insert([
            'room_id' => $room->id,
            'schedule_id' => $jadwal?->id,
            'tanggal' => $tanggal,
            'waktu_mulai' => $mulai,
            'waktu_selesai' => $selesai,
            'status' => $status,
            'menit_terjadwal' => $terjadwal,
            'menit_terpakai' => $terpakai,
            'utilisasi_pct' => $terjadwal > 0 ? round($terpakai * 100 / $terjadwal, 2) : null,
            'rule_id' => $aturan,
            'penjelasan' => $penjelasan,
            'computed_at' => now(),
        ]);
    }
}
