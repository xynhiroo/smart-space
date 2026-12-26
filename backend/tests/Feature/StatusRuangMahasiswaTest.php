<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\CalendarException;
use App\Models\MahasiswaAccount;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StatusRuangMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_is_redirected_to_mahasiswa_login_for_page_and_fragment(): void
    {
        $this->get(route('mahasiswa.home'))->assertRedirect(route('mahasiswa.login'));
        $this->get(route('mahasiswa.ruangan.daftar'))->assertRedirect(route('mahasiswa.login'));
    }

    public function test_admin_cannot_open_student_pages(): void
    {
        $admin = AdminAccount::create([
            'nama' => 'Admin Uji',
            'email' => 'admin.uji@smartspace.polibatam.ac.id',
            'password_hash' => Hash::make('rahasia-uji-123'),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('mahasiswa.home'))
            ->assertRedirect(route('mahasiswa.login'));

        $this->get(route('mahasiswa.ruangan.daftar'))
            ->assertRedirect(route('mahasiswa.login'));
    }

    public function test_page_shows_status_schedule_and_information_notes(): void
    {
        $room = $this->ruang('GU 101');
        $this->okupansi($room, '10:00:00', true);
        $this->jadwal($room, '13:00:00', '15:00:00', 'Mata Kuliah Uji 1', 'Dosen Karangan Satu');

        $this->masuk()
            ->get(route('mahasiswa.home'))
            ->assertOk()
            ->assertSee('GU 101')
            ->assertSee('Terisi')
            ->assertSee('Data simulasi')
            ->assertSee('PENRU atau TU')
            ->assertSee('Berikutnya, 13:00-15:00, Mata Kuliah Uji 1')
            ->assertDontSee('Dosen Karangan Satu')
            ->assertDontSee('Booking');
    }

    public function test_room_without_data_is_shown_as_no_data_with_reason_at_break_time(): void
    {
        $this->ruang('GU 101');
        $this->travelTo(Carbon::parse('2026-12-14 17:05:00', 'Asia/Jakarta'));

        $this->masuk()
            ->get(route('mahasiswa.home'))
            ->assertOk()
            ->assertSee('Tidak ada data')
            ->assertSee('Jeda pencatatan pukul 17.00');
    }

    public function test_empty_search_result_has_its_own_message(): void
    {
        $this->ruang('GU 101');

        $this->masuk()
            ->get(route('mahasiswa.home', ['cari' => 'zzz']))
            ->assertOk()
            ->assertSee('Ruang tidak ditemukan');
    }

    public function test_empty_filter_result_has_its_own_message(): void
    {
        $this->ruang('GU 101');

        $this->masuk()
            ->get(route('mahasiswa.home', ['status' => 'terisi']))
            ->assertOk()
            ->assertSee('Tidak ada ruang dengan filter ini');
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $this->masuk()
            ->from(route('mahasiswa.home'))
            ->get(route('mahasiswa.home', ['status' => 'rusak']))
            ->assertRedirect(route('mahasiswa.home'))
            ->assertSessionHasErrors(['status' => 'Status tidak valid']);
    }

    public function test_search_keyword_that_is_too_long_is_rejected(): void
    {
        $this->masuk()
            ->from(route('mahasiswa.home'))
            ->get(route('mahasiswa.home', ['cari' => str_repeat('a', 51)]))
            ->assertRedirect(route('mahasiswa.home'))
            ->assertSessionHasErrors(['cari' => 'Kata pencarian terlalu panjang (maksimal 50 karakter)']);
    }

    public function test_fragment_returns_only_the_room_list_without_the_page_layout(): void
    {
        $room = $this->ruang('GU 101');
        $this->okupansi($room, '10:00:00', false);

        $this->masuk()
            ->get(route('mahasiswa.ruangan.daftar'))
            ->assertOk()
            ->assertSee('GU 101')
            ->assertSee('Kosong')
            ->assertDontSee('<html', false)
            ->assertDontSee('Keluar');
    }

    public function test_holiday_page_shows_banner_without_routine_schedule_and_keeps_same_day_occupancy(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 18:10:00', 'Asia/Jakarta'));
        $room = $this->ruang('GU 101');
        DB::table('occupancy_logs')->insert([
            'room_id' => $room->id,
            'slot_mulai' => '2026-12-25 18:10:00',
            'is_occupied' => true,
            'source' => 'dummy',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('schedules')->insert([
            'room_id' => $room->id,
            'hari' => 'Jumat',
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '20:00:00',
            'mata_kuliah' => 'Mata Kuliah Libur',
            'dosen' => 'Dosen Karangan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        CalendarException::create([
            'tanggal_mulai' => '2026-12-25',
            'tanggal_selesai' => '2026-12-25',
            'tipe' => 'libur',
            'keterangan' => 'Hari Raya Natal',
        ]);

        $this->masuk()
            ->get(route('mahasiswa.home'))
            ->assertOk()
            ->assertSee('Hari libur akademik: Hari Raya Natal')
            ->assertSee('Tidak ada jadwal kuliah (hari libur)')
            ->assertSee('Terisi')
            ->assertDontSee('Sedang berlangsung')
            ->assertDontSee('Berikutnya,')
            ->assertDontSee('Mata Kuliah Libur');
    }

    public function test_weekend_page_shows_banner_without_schedule_and_ignores_friday_fallback_log(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 10:00:00', 'Asia/Jakarta'));
        $room = $this->ruang('GU 101');
        DB::table('occupancy_logs')->insert([
            'room_id' => $room->id,
            'slot_mulai' => '2026-12-25 22:50:00',
            'is_occupied' => true,
            'source' => 'dummy',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->masuk()
            ->get(route('mahasiswa.home'))
            ->assertOk()
            ->assertSee('Akhir pekan (Sabtu): tidak ada jadwal kuliah rutin')
            ->assertSee('Tidak ada jadwal kuliah (akhir pekan)')
            ->assertSee('Tidak ada data')
            ->assertDontSee('Sedang berlangsung')
            ->assertDontSee('Berikutnya,');
    }

    public function test_exam_or_special_event_shows_banner_and_keeps_schedule_running(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));
        $room = $this->ruang('GU 101');
        $this->okupansi($room, '10:00:00', false);
        $this->jadwal($room, '13:00:00', '15:00:00', 'Mata Kuliah Uji Ujian', 'Dosen Karangan');
        CalendarException::create([
            'tanggal_mulai' => '2026-12-14',
            'tanggal_selesai' => '2026-12-14',
            'tipe' => 'ujian',
            'keterangan' => 'UAS Ganjil 2026',
        ]);

        $this->masuk()
            ->get(route('mahasiswa.home'))
            ->assertOk()
            ->assertSee('Masa ujian (UAS Ganjil 2026)')
            ->assertSee('Jadwal dan kehadiran kelas dapat berbeda dari perkuliahan rutin.')
            ->assertSee('Berikutnya, 13:00-15:00, Mata Kuliah Uji Ujian');
    }

    public function test_normal_weekday_has_no_holiday_or_weekend_banner(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));
        $room = $this->ruang('GU 101');
        $this->okupansi($room, '10:00:00', false);
        $this->jadwal($room, '13:00:00', '15:00:00', 'Mata Kuliah Normal', 'Dosen Karangan');

        $this->masuk()
            ->get(route('mahasiswa.home'))
            ->assertOk()
            ->assertDontSee('Hari libur akademik')
            ->assertDontSee('Akhir pekan')
            ->assertDontSee('Masa ujian')
            ->assertDontSee('Kegiatan khusus')
            ->assertSee('Berikutnya, 13:00-15:00, Mata Kuliah Normal');
    }

    private function masuk(): self
    {
        $mahasiswa = MahasiswaAccount::create([
            'nim' => '3312501001',
            'password_hash' => Hash::make('password-uji-123'),
        ]);

        return $this->actingAs($mahasiswa, 'mahasiswa');
    }

    private function ruang(string $nama): Room
    {
        return Room::create([
            'nama_ruangan' => $nama,
            'kapasitas' => 30,
            'lokasi' => 'Gedung Uji Lantai 1',
            'status' => 'tersedia',
        ]);
    }

    private function okupansi(Room $room, string $jam, bool $terisi): void
    {
        DB::table('occupancy_logs')->insert([
            'room_id' => $room->id,
            'slot_mulai' => '2026-12-14 '.$jam,
            'is_occupied' => $terisi,
            'source' => 'dummy',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function jadwal(Room $room, string $mulai, string $selesai, string $mataKuliah, string $dosen): void
    {
        DB::table('schedules')->insert([
            'room_id' => $room->id,
            'hari' => 'Senin',
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
            'mata_kuliah' => $mataKuliah,
            'dosen' => $dosen,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
