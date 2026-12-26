<?php

namespace Tests\Feature;

use App\Models\CalendarException;
use App\Models\Room;
use App\Services\StatusRuangService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StatusRuangServiceTest extends TestCase
{
    use RefreshDatabase;

    private const SENIN = '2026-12-14';

    private const JUMAT = '2026-12-18';

    private const SABTU = '2026-12-19';

    private const NATAL_JUMAT = '2026-12-25';

    private const SABTU_SETELAH_NATAL = '2026-12-26';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_slot_dibulatkan_ke_awal_sepuluh_menit(): void
    {
        $hasil = $this->layanan()->daftar($this->waktu(self::SENIN, '10:07:45'));

        $this->assertSame('2026-12-14 10:00:00', $hasil['slot']->format('Y-m-d H:i:s'));
    }

    public function test_status_terisi_dan_kosong_dibaca_dari_slot_terkini(): void
    {
        $terisi = $this->ruang('GU 101');
        $kosong = $this->ruang('GU 102');
        $this->okupansi($terisi, self::SENIN, '10:00:00', true);
        $this->okupansi($kosong, self::SENIN, '10:00:00', false);
        $this->okupansi($kosong, self::SENIN, '09:50:00', true);

        $hasil = $this->layanan()->daftar($this->waktu(self::SENIN, '10:09:59'));

        $this->assertSame('terisi', $this->baris($hasil, $terisi)['status']);
        $this->assertSame('kosong', $this->baris($hasil, $kosong)['status']);
    }

    public function test_ruang_tanpa_baris_okupansi_menjadi_tidak_ada_data_bukan_kosong(): void
    {
        $room = $this->ruang();

        $baris = $this->baris($this->layanan()->daftar($this->waktu(self::SENIN, '10:00:00')), $room);

        $this->assertSame('tidak_ada_data', $baris['status']);
        $this->assertSame('Tidak ada data', $baris['label_status']);
        $this->assertNotNull($baris['keterangan']);
    }

    public function test_jeda_pukul_1700_menjadi_tidak_ada_data_dan_slot_berikutnya_normal(): void
    {
        $room = $this->ruang();
        $this->okupansi($room, self::SENIN, '17:00:00', true);
        $this->okupansi($room, self::SENIN, '17:10:00', false);

        $saatJeda = $this->baris($this->layanan()->daftar($this->waktu(self::SENIN, '17:05:00')), $room);
        $sesudahJeda = $this->baris($this->layanan()->daftar($this->waktu(self::SENIN, '17:10:00')), $room);

        $this->assertSame('tidak_ada_data', $saatJeda['status']);
        $this->assertStringContainsString('17.00', $saatJeda['keterangan']);
        $this->assertSame('kosong', $sesudahJeda['status']);
    }

    public function test_di_luar_jam_operasional_menjadi_tidak_ada_data(): void
    {
        $room = $this->ruang();
        $this->okupansi($room, self::SENIN, '23:00:00', true);

        foreach (['06:55:00', '23:00:00'] as $jam) {
            $baris = $this->baris($this->layanan()->daftar($this->waktu(self::SENIN, $jam)), $room);

            $this->assertSame('tidak_ada_data', $baris['status']);
            $this->assertStringContainsString('jam operasional', $baris['keterangan']);
        }
    }

    public function test_menit_terakhir_sebelum_tutup_masih_memakai_slot_terakhir(): void
    {
        $room = $this->ruang();
        $this->okupansi($room, self::SENIN, '22:50:00', true);

        $baris = $this->baris($this->layanan()->daftar($this->waktu(self::SENIN, '22:59:00')), $room);

        $this->assertSame('terisi', $baris['status']);
    }

    public function test_jadwal_berikutnya_dan_penanda_sedang_berlangsung(): void
    {
        $room = $this->ruang();
        $this->jadwal($room, 'Senin', '13:00:00', '15:00:00', ['mata_kuliah' => 'Mata Kuliah Uji 1']);

        $sebelum = $this->baris($this->layanan()->daftar($this->waktu(self::SENIN, '10:00:00')), $room)['jadwal'];
        $saatKuliah = $this->baris($this->layanan()->daftar($this->waktu(self::SENIN, '14:00:00')), $room)['jadwal'];
        $sesudah = $this->baris($this->layanan()->daftar($this->waktu(self::SENIN, '15:00:00')), $room)['jadwal'];

        $this->assertSame('Mata Kuliah Uji 1', $sebelum['mata_kuliah']);
        $this->assertSame('13:00', $sebelum['mulai']);
        $this->assertFalse($sebelum['berlangsung']);
        $this->assertTrue($saatKuliah['berlangsung']);
        $this->assertNull($sesudah);
    }

    public function test_jadwal_jumat_terbaca_untuk_kedua_ejaan(): void
    {
        $a = $this->ruang('GU 101');
        $b = $this->ruang('GU 102');
        $this->jadwal($a, "Jum'at", '10:00:00', '12:00:00');
        $this->jadwal($b, 'Jumat', '10:00:00', '12:00:00');

        $hasil = $this->layanan()->daftar($this->waktu(self::JUMAT, '09:00:00'));

        $this->assertNotNull($this->baris($hasil, $a)['jadwal']);
        $this->assertNotNull($this->baris($hasil, $b)['jadwal']);
    }

    public function test_akhir_pekan_tidak_punya_jadwal(): void
    {
        $room = $this->ruang();
        $this->jadwal($room, 'Senin', '13:00:00', '15:00:00');

        $baris = $this->baris($this->layanan()->daftar($this->waktu(self::SABTU, '10:00:00')), $room);

        $this->assertNull($baris['jadwal']);
    }

    public function test_nama_dosen_tidak_ikut_dalam_hasil(): void
    {
        $room = $this->ruang();
        $this->jadwal($room, 'Senin', '13:00:00', '15:00:00', ['dosen' => 'Dosen Karangan Satu']);

        $hasil = $this->layanan()->daftar($this->waktu(self::SENIN, '10:00:00'));

        $this->assertNotNull($this->baris($hasil, $room)['jadwal']);
        $this->assertStringNotContainsString('Dosen Karangan Satu', json_encode($hasil['ruang']));
    }

    public function test_pencarian_nama_ruang_dan_karakter_khusus_tidak_menjadi_wildcard(): void
    {
        $this->ruang('GU 101');
        $ta = $this->ruang('TA 202');
        $waktu = $this->waktu(self::SENIN, '10:00:00');

        $cariTa = $this->layanan()->daftar($waktu, 'ta');
        $cariPersen = $this->layanan()->daftar($waktu, '%');

        $this->assertSame([$ta->id], $cariTa['ruang']->pluck('id')->all());
        $this->assertCount(0, $cariPersen['ruang']);
    }

    public function test_lokasi_dinormalkan_dan_dapat_difilter(): void
    {
        $this->ruang('GU 101', 'Gedung lantai  6');
        $this->ruang('GU 102', 'GEDUNG LANTAI 6');
        $this->ruang('TA 202', 'gedung lantai 7');
        $this->ruang('TA 303', null);
        $waktu = $this->waktu(self::SENIN, '10:00:00');

        $semua = $this->layanan()->daftar($waktu);
        $lantaiEnam = $this->layanan()->daftar($waktu, null, 'gedung lantai 6');
        $tanpaLokasi = $this->layanan()->daftar($waktu, null, '-');

        $this->assertCount(3, $semua['pilihan_lokasi']);
        $this->assertSame('Gedung Lantai 6', $semua['pilihan_lokasi']['gedung lantai 6']);
        $this->assertSame('Lokasi belum diisi', $semua['pilihan_lokasi']['-']);
        $this->assertCount(2, $lantaiEnam['ruang']);
        $this->assertCount(1, $tanpaLokasi['ruang']);
    }

    public function test_filter_status_dan_ringkasan_dihitung_sebelum_filter_status(): void
    {
        $terisi = $this->ruang('GU 101');
        $kosong = $this->ruang('GU 102');
        $this->okupansi($terisi, self::SENIN, '10:00:00', true);
        $this->okupansi($kosong, self::SENIN, '10:00:00', false);

        $hasil = $this->layanan()->daftar($this->waktu(self::SENIN, '10:00:00'), status: 'terisi');

        $this->assertSame([$terisi->id], $hasil['ruang']->pluck('id')->all());
        $this->assertSame(2, $hasil['ringkasan']['total']);
        $this->assertSame(1, $hasil['ringkasan']['terisi']);
        $this->assertSame(1, $hasil['ringkasan']['kosong']);
    }

    public function test_hari_libur_nasional_mengosongkan_jadwal_dan_tetap_membaca_log_tanggal_tersebut(): void
    {
        Carbon::setTestNow($this->waktu(self::NATAL_JUMAT, '18:10:00'));
        $room = $this->ruang('GU 101');
        $this->jadwal($room, 'Jumat', '18:00:00', '20:00:00', ['mata_kuliah' => 'Kuliah Malam Uji']);
        $this->okupansi($room, self::NATAL_JUMAT, '18:10:00', true);
        CalendarException::create([
            'tanggal_mulai' => self::NATAL_JUMAT,
            'tanggal_selesai' => self::NATAL_JUMAT,
            'tipe' => 'libur',
            'keterangan' => 'Hari Raya Natal',
        ]);

        $hasil = $this->layanan()->daftar(Carbon::now('Asia/Jakarta'));
        $baris = $this->baris($hasil, $room);

        $this->assertSame('libur', $hasil['konteks_hari']['tipe']);
        $this->assertSame('Hari Raya Natal', $hasil['konteks_hari']['keterangan']);
        $this->assertSame('Hari libur akademik: Hari Raya Natal', $hasil['konteks_hari']['judul']);
        $this->assertNull($baris['jadwal']);
        $this->assertSame('terisi', $baris['status']);
    }

    public function test_akhir_pekan_tidak_menarik_fallback_log_hari_jumat(): void
    {
        Carbon::setTestNow($this->waktu(self::SABTU_SETELAH_NATAL, '10:00:00'));
        $room = $this->ruang('GU 101');
        $this->jadwal($room, 'Sabtu', '09:00:00', '11:00:00', ['mata_kuliah' => 'Kuliah Sabtu Palsu']);
        $this->okupansi($room, self::NATAL_JUMAT, '22:50:00', true);

        $hasil = $this->layanan()->daftar(Carbon::now('Asia/Jakarta'));
        $baris = $this->baris($hasil, $room);

        $this->assertSame('akhir_pekan', $hasil['konteks_hari']['tipe']);
        $this->assertSame('Sabtu', $hasil['konteks_hari']['keterangan']);
        $this->assertNull($baris['jadwal']);
        $this->assertSame('tidak_ada_data', $baris['status']);
    }

    public function test_masa_ujian_dan_kegiatan_khusus_tetap_memuat_jadwal(): void
    {
        Carbon::setTestNow($this->waktu(self::SENIN, '10:00:00'));
        $room = $this->ruang('GU 101');
        $this->jadwal($room, 'Senin', '09:00:00', '11:00:00', ['mata_kuliah' => 'Mata Kuliah Ujian']);
        $exception = CalendarException::create([
            'tanggal_mulai' => self::SENIN,
            'tanggal_selesai' => self::SENIN,
            'tipe' => 'ujian',
            'keterangan' => 'UAS Ganjil 2026',
        ]);

        $hasilUjian = $this->layanan()->daftar(Carbon::now('Asia/Jakarta'));
        $this->assertSame('ujian', $hasilUjian['konteks_hari']['tipe']);
        $this->assertSame('Masa ujian (UAS Ganjil 2026)', $hasilUjian['konteks_hari']['judul']);
        $this->assertNotNull($this->baris($hasilUjian, $room)['jadwal']);

        $exception->update(['tipe' => 'kegiatan_khusus', 'keterangan' => 'Dies Natalis']);
        $hasilKegiatan = $this->layanan()->daftar(Carbon::now('Asia/Jakarta'));
        $this->assertSame('kegiatan_khusus', $hasilKegiatan['konteks_hari']['tipe']);
        $this->assertSame('Kegiatan khusus (Dies Natalis)', $hasilKegiatan['konteks_hari']['judul']);
        $this->assertNotNull($this->baris($hasilKegiatan, $room)['jadwal']);
    }

    public function test_hari_kuliah_normal_memiliki_konteks_normal(): void
    {
        Carbon::setTestNow($this->waktu(self::SENIN, '10:00:00'));
        $this->ruang('GU 101');

        $hasil = $this->layanan()->daftar(Carbon::now('Asia/Jakarta'));

        $this->assertSame('normal', $hasil['konteks_hari']['tipe']);
        $this->assertNull($hasil['konteks_hari']['judul']);
    }

    public function test_prioritas_libur_mengalahkan_akhir_pekan(): void
    {
        Carbon::setTestNow($this->waktu(self::SABTU_SETELAH_NATAL, '10:00:00'));
        CalendarException::create([
            'tanggal_mulai' => self::SABTU_SETELAH_NATAL,
            'tanggal_selesai' => self::SABTU_SETELAH_NATAL,
            'tipe' => 'libur',
            'keterangan' => 'Cuti Bersama',
        ]);

        $hasil = $this->layanan()->daftar(Carbon::now('Asia/Jakarta'));

        $this->assertSame('libur', $hasil['konteks_hari']['tipe']);
        $this->assertSame('Cuti Bersama', $hasil['konteks_hari']['keterangan']);
    }

    private function layanan(): StatusRuangService
    {
        return app(StatusRuangService::class);
    }

    private function waktu(string $tanggal, string $jam): Carbon
    {
        return Carbon::parse($tanggal.' '.$jam, 'Asia/Jakarta');
    }

    private function ruang(string $nama = 'GU 101', ?string $lokasi = 'Gedung Uji Lantai 1'): Room
    {
        return Room::create([
            'nama_ruangan' => $nama,
            'kapasitas' => 30,
            'lokasi' => $lokasi,
            'status' => 'tersedia',
        ]);
    }

    private function okupansi(Room $room, string $tanggal, string $jam, bool $terisi): void
    {
        DB::table('occupancy_logs')->insert([
            'room_id' => $room->id,
            'slot_mulai' => $tanggal.' '.$jam,
            'is_occupied' => $terisi,
            'source' => 'dummy',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function jadwal(Room $room, string $hari, string $mulai, string $selesai, array $tambahan = []): void
    {
        DB::table('schedules')->insert(array_merge([
            'room_id' => $room->id,
            'hari' => $hari,
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
            'mata_kuliah' => 'Mata Kuliah Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ], $tambahan));
    }

    private function baris(array $hasil, Room $room): array
    {
        return $hasil['ruang']->firstWhere('id', $room->id);
    }
}
