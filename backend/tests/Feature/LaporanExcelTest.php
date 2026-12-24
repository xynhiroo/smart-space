<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use App\Models\Room;
use App\Models\Schedule;
use Database\Seeders\AccountSeeder;
use Database\Seeders\ThresholdSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class LaporanExcelTest extends TestCase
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

    public function test_tamu_dan_mahasiswa_ditolak_untuk_halaman_dan_unduhan(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.reports.download'))->assertRedirect(route('admin.login'));

        $mahasiswa = MahasiswaAccount::firstOrFail();
        $this->actingAs($mahasiswa, 'mahasiswa')->get(route('admin.reports.index'))->assertRedirect(route('admin.login'));
        $this->actingAs($mahasiswa, 'mahasiswa')->get(route('admin.reports.download'))->assertRedirect(route('admin.login'));
    }

    public function test_halaman_atur_laporan_tampil_dengan_label_simulasi(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Laporan pemanfaatan ruang')
            ->assertSee('Atur laporan')
            ->assertSee('Pratinjau laporan')
            ->assertSee('Data simulasi')
            ->assertSee('Hari ini')
            ->assertSee('Minggu ini')
            ->assertSee('Semester')
            ->assertSee('Kustom')
            ->assertSee('Bulan sebelumnya')
            ->assertSee('Bulan berikutnya')
            ->assertSee('Terapkan periode')
            ->assertSee('Semua 2 ruangan')
            ->assertSee('Ringkasan utilisasi')
            ->assertSee('Status per ruang')
            ->assertSee('Pemakaian di luar jadwal')
            ->assertSee('Insight')
            ->assertSee('Unduh PDF')
            ->assertSee('Unduh Excel')
            ->assertSee('GU 702')
            ->assertSee('Lab Jaringan')
            ->assertSee('Rentang maksimal satu semester')
            ->assertSee('Rentang aktif:')
            ->assertSee('x-show="periode === \'kustom\'"', false)
            ->assertSee('x-cloak', false)
            ->assertSee('placeholder="HH/BB/TTTT"', false)
            ->assertSee('type="hidden" name="tanggal_mulai"', false)
            ->assertSee('type="hidden" name="tanggal_selesai"', false)
            ->assertDontSee('type="date"', false);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.reports.index', [
                'periode' => 'kustom',
                'tanggal_mulai' => '2026-10-05',
                'tanggal_selesai' => '2026-10-09',
            ]))
            ->assertOk()
            ->assertSee('\u0022initialPeriode\u0022:\u0022kustom\u0022', false)
            ->assertSee('\u0022initialStart\u0022:\u00222026-10-05\u0022', false)
            ->assertSee('\u0022initialEnd\u0022:\u00222026-10-09\u0022', false)
            ->assertDontSee('type="date"', false);
    }

    public function test_pratinjau_dan_ekspor_menghormati_filter_isi_dan_multi_ruangan(): void
    {
        Http::fake();

        $preview = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.reports.preview', [
                'periode' => 'kustom',
                'tanggal_mulai' => '2026-10-05',
                'tanggal_selesai' => '2026-10-09',
                'room_ids' => [$this->roomA->id, $this->roomB->id],
                'isi_submitted' => '1',
                'isi' => ['ringkasan_utilisasi', 'status_per_ruang'],
            ]));

        $preview->assertOk()
            ->assertSee('Ringkasan utilisasi')
            ->assertSee('Status per ruang')
            ->assertSee('GU 702')
            ->assertSee('Lab Jaringan')
            ->assertDontSee('Pemakaian di luar jadwal');

        Http::assertNothingSent();

        $excel = $this->actingAs($this->admin, 'admin')->get($this->urlUnduh([
            'room_ids' => [$this->roomA->id, $this->roomB->id],
            'isi_submitted' => '1',
            'isi' => ['ringkasan_utilisasi', 'pemakaian_luar_jadwal'],
        ]));

        $excel->assertOk();
        $buku = $this->bacaXlsx($excel);
        $this->assertSame(['Ringkasan', 'Luar Jadwal'], array_keys($buku));
        $this->assertStringNotContainsString('Kesimpulan analisis', $this->teks($buku['Ringkasan']));
    }

    public function test_validasi_isi_laporan_kosong_ditolak(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->getJson($this->urlUnduh(['isi_submitted' => '1']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('isi');

        $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.reports.preview', [
                'periode' => 'kustom',
                'tanggal_mulai' => '2026-10-09',
                'tanggal_selesai' => '2026-10-05',
                'isi_submitted' => '1',
                'isi' => ['ringkasan_utilisasi'],
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('tanggal_selesai');
    }

    public function test_unduh_seluruh_ruang_menghasilkan_empat_sheet_dengan_isi_benar(): void
    {
        Http::fake([self::POLA_INSIGHT => Http::response([
            'ringkasan_utama' => 'Ringkasan otomatis uji.',
            'sorotan_utilisasi' => 'Sorotan utilisasi uji.',
            'pola_sesi_kosong' => 'Pola sesi kosong uji.',
            'episode_luar_jadwal' => 'Episode luar jadwal uji.',
            'catatan_keterbatasan' => 'Seluruh angka berasal dari data simulasi uji.',
        ], 200)]);

        $respons = $this->actingAs($this->admin, 'admin')->get($this->urlUnduh());

        $respons->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $respons->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'laporan-smart-space-2026-10-05-sd-2026-10-09.xlsx',
            (string) $respons->headers->get('Content-Disposition')
        );

        $buku = $this->bacaXlsx($respons);

        $this->assertSame(['Ringkasan', 'Utilisasi', 'Sesi', 'Luar Jadwal'], array_keys($buku));

        $ringkasan = $this->teks($buku['Ringkasan']);
        $this->assertStringContainsString('Laporan Pemanfaatan Ruang Smart Space', $ringkasan);
        $this->assertStringContainsString('Data simulasi', $ringkasan);
        $this->assertStringContainsString('Semua ruang', $ringkasan);
        $this->assertStringContainsString('Ringkasan otomatis uji.', $ringkasan);
        $this->assertStringContainsString('Seluruh angka berasal dari data simulasi uji.', $ringkasan);

        $barisA = $this->cariBaris($buku['Utilisasi'], 'GU 702');
        $this->assertSame(120, $barisA[1]);
        $this->assertSame(110, $barisA[2]);
        $this->assertEqualsWithDelta(91.67, $barisA[4], 0.001);
        $this->assertSame('Tinggi', $barisA[5]);

        $barisB = $this->cariBaris($buku['Utilisasi'], 'Lab Jaringan');
        $this->assertEqualsWithDelta(8.33, $barisB[4], 0.001);
        $this->assertSame('Rendah', $barisB[5]);

        $this->assertStringContainsString('Sesi kosong uji.', $this->teks($buku['Sesi']));
        $this->assertStringNotContainsString('Sesi sesuai jadwal uji.', $this->teks($buku['Sesi']));
        $this->assertStringContainsString('Pemakaian luar jadwal uji.', $this->teks($buku['Luar Jadwal']));

        $semua = $this->teks($buku['Ringkasan']).$this->teks($buku['Utilisasi']).$this->teks($buku['Sesi']).$this->teks($buku['Luar Jadwal']);
        $this->assertStringNotContainsString('Dosen Karangan', $semua);
    }

    public function test_laporan_satu_ruang_terfilter_dan_tidak_memanggil_layanan_ai(): void
    {
        Http::fake();

        $respons = $this->actingAs($this->admin, 'admin')->get($this->urlUnduh(['room_id' => $this->roomB->id]));

        $respons->assertOk();
        Http::assertNothingSent();
        $buku = $this->bacaXlsx($respons);

        $this->assertCount(3, $buku['Utilisasi']);
        $this->assertStringContainsString('Lab Jaringan', $this->teks($buku['Utilisasi']));
        $this->assertStringContainsString('TOTAL', $this->teks($buku['Utilisasi']));
        $this->assertStringNotContainsString('GU 702', $this->teks($buku['Utilisasi']));
        $this->assertStringContainsString('Ringkasan otomatis hanya tersedia untuk laporan seluruh ruang.', $this->teks($buku['Ringkasan']));
        $this->assertStringContainsString('ruang-'.$this->roomB->id.'.xlsx', (string) $respons->headers->get('Content-Disposition'));
    }

    public function test_excel_memiliki_lebar_kolom_eksplisit_formula_autofilter_dan_print_titles(): void
    {
        Http::fake([self::POLA_INSIGHT => Http::response([
            'ringkasan_utama' => 'Utilisasi gabungan 84.3% dengan 43.3 jam terpakai.',
            'catatan_keterbatasan' => 'Data simulasi – bukan aktual.',
        ], 200)]);

        $respons = $this->actingAs($this->admin, 'admin')->get($this->urlUnduh());
        $respons->assertOk();

        $asli = $respons->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($asli) === true);

        $sheet1 = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet2 = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
        $sheet3 = (string) $zip->getFromName('xl/worksheets/sheet3.xml');
        $sheet4 = (string) $zip->getFromName('xl/worksheets/sheet4.xml');
        $workbook = (string) $zip->getFromName('xl/workbook.xml');
        $zip->close();

        // Merge & formula & print setup
        $this->assertStringContainsString('<mergeCells', $sheet1);
        $this->assertStringContainsString('orientation="landscape"', $sheet1);
        $this->assertStringContainsString('<autoFilter ref="A1:I3"/>', $sheet2);
        $this->assertStringContainsString('<autoFilter ref="A3:H4"/>', $sheet3);
        $this->assertStringContainsString('<autoFilter ref="A3:G4"/>', $sheet4);
        $this->assertStringContainsString('<f>SUM(B2:B3)</f>', $sheet2);
        $this->assertStringContainsString('_xlnm.Print_Titles', $workbook);

        // Tidak ada kolom yang memakai lebar default 13 atau kurang
        foreach ([$sheet1, $sheet2, $sheet3, $sheet4] as $xml) {
            preg_match_all('/<col[^>]*width="([0-9.]+)"/', $xml, $cocok);
            $this->assertNotEmpty($cocok[1]);
            foreach ($cocok[1] as $lebar) {
                $this->assertGreaterThan(13, (float) $lebar);
            }
        }

        // Format angka & tanda hubung di Kesimpulan Analisis
        $this->assertStringContainsString('84,3%', $sheet1);
        $this->assertStringContainsString('43,3 jam', $sheet1);
        $this->assertStringNotContainsString('–', $sheet1);
    }

    public function test_laporan_tetap_jadi_saat_layanan_ai_mati(): void
    {
        Http::fake([
            self::POLA_INSIGHT => function () {
                throw new ConnectionException('Connection refused');
            },
        ]);

        $respons = $this->actingAs($this->admin, 'admin')->get($this->urlUnduh());

        $respons->assertOk();
        $ringkasan = $this->teks($this->bacaXlsx($respons)['Ringkasan']);
        $this->assertStringContainsString('Kesimpulan analisis belum dapat dimuat', $ringkasan);
        $this->assertStringContainsString('Data simulasi', $ringkasan);
    }

    public function test_periode_tanpa_data_ditolak_dengan_pesan_dan_tanpa_berkas(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.reports.index'))
            ->get($this->urlUnduh(['tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-11-05']))
            ->assertRedirect(route('admin.reports.index'))
            ->assertSessionHasErrors('periode');

        $this->actingAs($this->admin, 'admin')
            ->getJson($this->urlUnduh(['tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-11-05']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('periode');
    }

    public function test_validasi_tanggal_terbalik_lebih_dari_satu_semester_ruang_dan_format(): void
    {
        $admin = $this->actingAs($this->admin, 'admin');

        $admin->from(route('admin.reports.index'))
            ->get($this->urlUnduh(['tanggal_mulai' => '2026-10-09', 'tanggal_selesai' => '2026-10-05']))
            ->assertSessionHasErrors(['tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai']);

        $admin->from(route('admin.reports.index'))
            ->get($this->urlUnduh(['tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2027-06-30']))
            ->assertSessionHasErrors('tanggal_selesai');

        $admin->from(route('admin.reports.index'))
            ->get($this->urlUnduh(['room_id' => 999999]))
            ->assertSessionHasErrors(['room_id' => 'Ruangan tidak ditemukan']);

        $admin->from(route('admin.reports.index'))
            ->get($this->urlUnduh(['format' => 'docx']))
            ->assertSessionHasErrors(['format' => 'Format laporan tidak valid']);

        $admin->from(route('admin.reports.index'))
            ->get(route('admin.reports.download', ['periode' => 'kustom']))
            ->assertSessionHasErrors(['tanggal_mulai', 'tanggal_selesai']);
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
            'format' => 'xlsx',
        ], $tambahan));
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

    /**
     * @return array<string, array<int, array<int, mixed>>>
     */
    private function bacaXlsx($respons): array
    {
        $asli = $respons->baseResponse->getFile()->getPathname();
        $dasar = tempnam(sys_get_temp_dir(), 'uji_');
        $salinan = $dasar.'.xlsx';
        @unlink($dasar);
        copy($asli, $salinan);

        $buku = [];
        $reader = new Reader();
        $reader->open($salinan);
        foreach ($reader->getSheetIterator() as $sheet) {
            $baris = [];
            foreach ($sheet->getRowIterator() as $row) {
                $baris[] = $row->toArray();
            }
            $buku[$sheet->getName()] = $baris;
        }
        $reader->close();
        @unlink($salinan);

        return $buku;
    }

    /**
     * @param  array<int, array<int, mixed>>  $sheet
     */
    private function teks(array $sheet): string
    {
        return (string) json_encode($sheet, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<int, array<int, mixed>>  $sheet
     * @return array<int, mixed>
     */
    private function cariBaris(array $sheet, string $kolomPertama): array
    {
        foreach ($sheet as $baris) {
            if (($baris[0] ?? null) === $kolomPertama) {
                return $baris;
            }
        }

        $this->fail("Baris '{$kolomPertama}' tidak ditemukan pada sheet.");
    }
}
