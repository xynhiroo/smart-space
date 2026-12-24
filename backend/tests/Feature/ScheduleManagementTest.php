<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use App\Models\Room;
use App\Models\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    private const CATATAN = 'Hasil klasifikasi yang sudah tersimpan tidak berubah. Jalankan ulang klasifikasi dari Dashboard jika ingin memperbarui hasil analisis.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_admin_login_for_every_schedule_route(): void
    {
        $room = $this->room();
        $schedule = $this->schedule($room);

        $this->get(route('admin.schedules.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.schedules.create'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.schedules.store'), $this->payload($room))->assertRedirect(route('admin.login'));
        $this->get(route('admin.schedules.edit', $schedule))->assertRedirect(route('admin.login'));
        $this->put(route('admin.schedules.update', $schedule), $this->payload($room))->assertRedirect(route('admin.login'));
        $this->delete(route('admin.schedules.destroy', $schedule))->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('schedules', 1);
    }

    public function test_mahasiswa_cannot_open_admin_schedule_pages(): void
    {
        $mahasiswa = MahasiswaAccount::create([
            'nim' => '3312501001',
            'password_hash' => Hash::make('password-uji-123'),
        ]);

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get(route('admin.schedules.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_sees_schedule_list_without_lecturer_column(): void
    {
        $room = $this->room(['nama_ruangan' => 'GU 101']);
        $this->schedule($room, ['dosen' => 'Dosen Karangan Satu']);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('GU 101')
            ->assertSee('Mata Kuliah Uji 1')
            ->assertSee('08:00 - 10:00')
            ->assertDontSee('<th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider">Dosen</th>', false);
    }


    public function test_ajax_schedule_search_filters_and_pagination_return_only_the_table_partial(): void
    {
        $room = $this->room();
        for ($index = 1; $index <= 16; $index++) {
            $mulaiMenit = 8 * 60 + (($index - 1) * 10);
            $this->schedule($room, [
                'hari' => 'Senin',
                'jam_mulai' => sprintf('%02d:%02d:00', intdiv($mulaiMenit, 60), $mulaiMenit % 60),
                'jam_selesai' => sprintf('%02d:%02d:00', intdiv($mulaiMenit + 10, 60), ($mulaiMenit + 10) % 60),
                'mata_kuliah' => sprintf('Mata Kuliah Uji %02d', $index),
            ]);
        }
        $this->schedule($room, ['hari' => 'Selasa', 'mata_kuliah' => 'Mata Kuliah Uji Selasa']);

        $this->actingAs($this->admin(), 'admin')
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('admin.schedules.index', [
                'cari' => 'Mata Kuliah Uji',
                'room_id' => $room->id,
                'hari' => 'Senin',
            ]))
            ->assertOk()
            ->assertSee('Mata Kuliah Uji 01')
            ->assertDontSee('Mata Kuliah Uji Selasa')
            ->assertDontSee('Kelola Jadwal')
            ->assertSee('room_id='.$room->id)
            ->assertSee('page=2');

        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('admin.schedules.index', [
                'cari' => 'Mata Kuliah Uji',
                'room_id' => $room->id,
                'hari' => 'Senin',
                'page' => 2,
            ]))
            ->assertOk()
            ->assertSee('Mata Kuliah Uji 16')
            ->assertDontSee('Mata Kuliah Uji 01');
    }

    public function test_admin_sees_empty_state_when_there_are_no_schedules(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('Belum ada jadwal.');
    }

    public function test_admin_can_open_create_and_edit_forms(): void
    {
        $room = $this->room();
        $schedule = $this->schedule($room);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.schedules.create'))
            ->assertOk()
            ->assertSee('Tambah Jadwal');

        $this->get(route('admin.schedules.edit', $schedule))
            ->assertOk()
            ->assertSee('Ubah Jadwal')
            ->assertSee('Mata Kuliah Uji 1');
    }

    public function test_admin_can_create_schedule_and_is_told_to_rerun_classification(): void
    {
        $room = $this->room();

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.schedules.store'), $this->payload($room, [
                'kelas' => '3A',
                'dosen' => 'Dosen Karangan Satu',
                'shift' => 'Pagi',
            ]))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('status', 'Jadwal berhasil ditambahkan. '.self::CATATAN);

        $this->assertDatabaseHas('schedules', [
            'room_id' => $room->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'mata_kuliah' => 'Mata Kuliah Uji 1',
            'kelas' => '3A',
        ]);
    }

    public function test_class_lecturer_and_shift_are_optional(): void
    {
        $room = $this->room();

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.schedules.store'), $this->payload($room))
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseHas('schedules', [
            'mata_kuliah' => 'Mata Kuliah Uji 1',
            'kelas' => null,
            'dosen' => null,
            'shift' => null,
        ]);
    }

    public function test_create_schedule_validation_errors_are_returned(): void
    {
        $room = $this->room();

        $this->actingAs($this->admin(), 'admin')
            ->from(route('admin.schedules.create'))
            ->post(route('admin.schedules.store'), [
                'room_id' => '',
                'hari' => '',
                'jam_mulai' => '',
                'jam_selesai' => '',
                'mata_kuliah' => '',
            ])
            ->assertRedirect(route('admin.schedules.create'))
            ->assertSessionHasErrors([
                'room_id' => 'Ruangan wajib dipilih',
                'hari' => 'Hari wajib dipilih',
                'jam_mulai' => 'Jam mulai wajib diisi',
                'jam_selesai' => 'Jam selesai wajib diisi',
                'mata_kuliah' => 'Mata kuliah wajib diisi',
            ]);

        $this->from(route('admin.schedules.create'))
            ->post(route('admin.schedules.store'), $this->payload($room, ['hari' => 'Minggu']))
            ->assertSessionHasErrors(['hari' => 'Hari tidak valid']);

        $this->from(route('admin.schedules.create'))
            ->post(route('admin.schedules.store'), $this->payload($room, ['room_id' => 999999]))
            ->assertSessionHasErrors(['room_id' => 'Ruangan tidak ditemukan']);

        $this->from(route('admin.schedules.create'))
            ->post(route('admin.schedules.store'), $this->payload($room, ['jam_mulai' => 'abc']))
            ->assertSessionHasErrors(['jam_mulai' => 'Format jam mulai tidak valid (JJ:MM)']);

        $this->from(route('admin.schedules.create'))
            ->post(route('admin.schedules.store'), $this->payload($room, ['jam_mulai' => '10:00', 'jam_selesai' => '08:00']))
            ->assertSessionHasErrors(['jam_selesai' => 'Jam selesai harus setelah jam mulai']);

        $this->from(route('admin.schedules.create'))
            ->post(route('admin.schedules.store'), $this->payload($room, ['jam_mulai' => '08:00', 'jam_selesai' => '08:00']))
            ->assertSessionHasErrors(['jam_selesai' => 'Jam selesai harus setelah jam mulai']);

        $this->assertDatabaseCount('schedules', 0);
    }

    public function test_every_kind_of_overlap_is_rejected(): void
    {
        $room = $this->room();
        $this->schedule($room);
        $admin = $this->admin();

        $kasus = [
            ['07:00', '08:10'],
            ['09:50', '11:00'],
            ['09:00', '09:30'],
            ['07:00', '12:00'],
            ['08:00', '10:00'],
        ];

        foreach ($kasus as [$mulai, $selesai]) {
            $this->actingAs($admin, 'admin')
                ->from(route('admin.schedules.create'))
                ->post(route('admin.schedules.store'), $this->payload($room, [
                    'jam_mulai' => $mulai,
                    'jam_selesai' => $selesai,
                    'mata_kuliah' => 'Mata Kuliah Uji 2',
                ]))
                ->assertRedirect(route('admin.schedules.create'))
                ->assertSessionHasErrors([
                    'jam_mulai' => 'Jadwal bertumpuk dengan Mata Kuliah Uji 1 (08:00 - 10:00) pada ruangan dan hari yang sama',
                ]);
        }

        $this->assertDatabaseCount('schedules', 1);
    }

    public function test_adjacent_schedules_are_allowed(): void
    {
        $room = $this->room();
        $this->schedule($room);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.schedules.store'), $this->payload($room, [
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:00',
                'mata_kuliah' => 'Mata Kuliah Uji 2',
            ]))
            ->assertRedirect(route('admin.schedules.index'));

        $this->post(route('admin.schedules.store'), $this->payload($room, [
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:00',
            'mata_kuliah' => 'Mata Kuliah Uji 3',
        ]))->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseCount('schedules', 3);
    }

    public function test_same_time_is_allowed_in_another_room_or_on_another_day(): void
    {
        $room = $this->room(['nama_ruangan' => 'GU 101']);
        $other = $this->room(['nama_ruangan' => 'TA 202']);
        $this->schedule($room);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.schedules.store'), $this->payload($other, ['mata_kuliah' => 'Mata Kuliah Uji 2']))
            ->assertRedirect(route('admin.schedules.index'));

        $this->post(route('admin.schedules.store'), $this->payload($room, ['hari' => 'Selasa', 'mata_kuliah' => 'Mata Kuliah Uji 3']))
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseCount('schedules', 3);
    }

    public function test_jumat_spellings_are_treated_as_the_same_day(): void
    {
        $room = $this->room();
        $this->schedule($room, ['hari' => "Jum'at"]);

        $this->assertNotNull(Schedule::cariBentrok($room->id, 'Jumat', '09:00', '09:30'));
        $this->assertNotNull(Schedule::cariBentrok($room->id, "Jum'at", '09:00', '09:30'));
        $this->assertNull(Schedule::cariBentrok($room->id, 'Jumat', '10:00', '11:00'));
    }

    public function test_updating_a_schedule_is_not_a_conflict_with_itself(): void
    {
        $room = $this->room();
        $schedule = $this->schedule($room);

        $this->actingAs($this->admin(), 'admin')
            ->put(route('admin.schedules.update', $schedule), $this->payload($room, [
                'mata_kuliah' => 'Mata Kuliah Uji Baru',
            ]))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('status', 'Jadwal berhasil diperbarui. '.self::CATATAN);

        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
            'mata_kuliah' => 'Mata Kuliah Uji Baru',
        ]);
    }

    public function test_update_cannot_overlap_another_schedule(): void
    {
        $room = $this->room();
        $this->schedule($room);
        $kedua = $this->schedule($room, [
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'mata_kuliah' => 'Mata Kuliah Uji 2',
        ]);

        $this->actingAs($this->admin(), 'admin')
            ->from(route('admin.schedules.edit', $kedua))
            ->put(route('admin.schedules.update', $kedua), $this->payload($room, [
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'mata_kuliah' => 'Mata Kuliah Uji 2',
            ]))
            ->assertRedirect(route('admin.schedules.edit', $kedua))
            ->assertSessionHasErrors([
                'jam_mulai' => 'Jadwal bertumpuk dengan Mata Kuliah Uji 1 (08:00 - 10:00) pada ruangan dan hari yang sama',
            ]);

        $this->assertDatabaseHas('schedules', ['id' => $kedua->id, 'jam_mulai' => '10:00:00']);
    }

    public function test_admin_can_delete_schedule_without_classification_results(): void
    {
        $room = $this->room();
        $schedule = $this->schedule($room);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.schedules.destroy', $schedule))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('status', 'Jadwal berhasil dihapus.');

        $this->assertDatabaseMissing('schedules', ['id' => $schedule->id]);
    }

    public function test_schedule_with_classification_results_cannot_be_deleted(): void
    {
        $room = $this->room();
        $schedule = $this->schedule($room);
        $this->hasilKlasifikasi($room, $schedule, 2);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.schedules.destroy', $schedule))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHasErrors([
                'schedule' => 'Jadwal Mata Kuliah Uji 1 tidak dapat dihapus karena sudah memiliki 2 hasil klasifikasi. Jadwal yang sudah dipakai dalam hasil klasifikasi dipertahankan agar riwayat analitik tidak hilang.',
            ]);

        $this->assertDatabaseHas('schedules', ['id' => $schedule->id]);
        $this->assertEquals(2, DB::table('classification_results')->where('schedule_id', $schedule->id)->count());
    }

    public function test_saving_a_schedule_leaves_existing_classification_results_untouched(): void
    {
        $room = $this->room();
        $schedule = $this->schedule($room);
        $this->hasilKlasifikasi($room, $schedule, 1);
        $sebelum = DB::table('classification_results')->where('schedule_id', $schedule->id)->first();

        $this->actingAs($this->admin(), 'admin')
            ->put(route('admin.schedules.update', $schedule), $this->payload($room, [
                'jam_mulai' => '13:00',
                'jam_selesai' => '15:00',
            ]))
            ->assertRedirect(route('admin.schedules.index'));

        $this->post(route('admin.schedules.store'), $this->payload($room, [
            'jam_mulai' => '18:00',
            'jam_selesai' => '20:00',
            'mata_kuliah' => 'Mata Kuliah Uji 2',
        ]))->assertRedirect(route('admin.schedules.index'));

        $this->assertEquals(1, DB::table('classification_results')->count());
        $sesudah = DB::table('classification_results')->where('schedule_id', $schedule->id)->first();
        $this->assertEquals($sebelum, $sesudah);
    }

    public function test_admin_can_search_filter_and_view_schedule_detail_dialog(): void
    {
        $roomA = $this->room(['nama_ruangan' => 'GU 702']);
        $roomB = $this->room(['nama_ruangan' => 'TA 10.3']);

        $jadwalA = $this->schedule($roomA, [
            'hari' => 'Senin',
            'mata_kuliah' => 'Basis Data Lanjut',
            'kelas' => 'IF-3A',
            'dosen' => 'Dosen BD',
        ]);
        $this->schedule($roomB, [
            'hari' => 'Selasa',
            'mata_kuliah' => 'Jaringan Komputer',
            'kelas' => 'IF-3B',
            'dosen' => 'Dosen JK',
        ]);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.schedules.index', [
                'cari' => 'Basis Data',
                'room_id' => $roomA->id,
                'hari' => 'Senin',
            ]))
            ->assertOk()
            ->assertSee('Basis Data Lanjut')
            ->assertSee('id="schedule-detail-modal"', false)
            ->assertSee('id="schedules-data-json"', false)
            ->assertSee('aria-label="Lihat detail jadwal '.$jadwalA->mata_kuliah.'"', false)
            ->assertSee('aria-label="Ubah jadwal '.$jadwalA->mata_kuliah.'"', false)
            ->assertSee('aria-label="Hapus jadwal '.$jadwalA->mata_kuliah.'"', false)
            ->assertDontSee('Jaringan Komputer');
    }

    public function test_action_buttons_and_custom_numeric_pagination_are_rendered(): void
    {
        $room = $this->room(['nama_ruangan' => 'GU 702']);
        for ($index = 1; $index <= 17; $index++) {
            $mulaiMenit = 7 * 60 + (($index - 1) * 20);
            $this->schedule($room, [
                'hari' => 'Senin',
                'jam_mulai' => sprintf('%02d:%02d:00', intdiv($mulaiMenit, 60), $mulaiMenit % 60),
                'jam_selesai' => sprintf('%02d:%02d:00', intdiv($mulaiMenit + 10, 60), ($mulaiMenit + 10) % 60),
                'mata_kuliah' => sprintf('Kuliah Paging %02d', $index),
            ]);
        }

        $response = $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('aria-label="Halaman sebelumnya"', false)
            ->assertSee('aria-label="Halaman berikutnya"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('aria-label="Halaman 2"', false)
            ->assertSee('Menampilkan')
            ->assertSee('jadwal')
            ->assertDontSee('>Previous<', false)
            ->assertDontSee('>Next<', false)
            ->assertDontSee('>Sebelumnya<', false)
            ->assertDontSee('>Berikutnya<', false);

        $response->assertSee('id="schedule-form-modal"', false);
    }

    public function test_modal_validation_rejects_non_ten_minute_and_out_of_range_times(): void
    {
        $room = $this->room();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.schedules.index'))
            ->post(route('admin.schedules.store'), $this->payload($room, [
                '_modal_mode' => 'create',
                '_modal_action' => route('admin.schedules.store'),
                'jam_mulai' => '08:05',
                'jam_selesai' => '09:00',
            ]))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHasErrors([
                'jam_mulai' => 'Jam mulai dan jam selesai harus kelipatan 10 menit.',
            ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.schedules.index'))
            ->post(route('admin.schedules.store'), $this->payload($room, [
                '_modal_mode' => 'create',
                '_modal_action' => route('admin.schedules.store'),
                'jam_mulai' => '06:00',
                'jam_selesai' => '08:00',
            ]))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHasErrors([
                'jam_mulai' => 'Jam jadwal harus berada dalam rentang operasional 07:00–23:00 WIB.',
            ]);

        $this->actingAs($admin, 'admin')
            ->withSession([
                '_old_input' => [
                    '_modal_mode' => 'create',
                    '_modal_action' => route('admin.schedules.store'),
                    'mata_kuliah' => 'Matkul Salah Jam',
                ],
            ])
            ->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('id="schedule-form-modal"', false)
            ->assertSee('Matkul Salah Jam');
    }

    public function test_calendar_mode_auto_selects_first_room_shows_all_blocks_and_no_fake_import_button(): void
    {
        $roomA = $this->room(['nama_ruangan' => 'GU 101']);
        $roomB = $this->room(['nama_ruangan' => 'TA 202']);

        // Buat 18 jadwal pada ruangan pertama agar terbukti tidak terpotong pagination 15 baris
        for ($index = 1; $index <= 18; $index++) {
            $mulaiMenit = 7 * 60 + (($index - 1) * 30);
            $this->schedule($roomA, [
                'hari' => 'Senin',
                'jam_mulai' => sprintf('%02d:%02d:00', intdiv($mulaiMenit, 60), $mulaiMenit % 60),
                'jam_selesai' => sprintf('%02d:%02d:00', intdiv($mulaiMenit + 20, 60), ($mulaiMenit + 20) % 60),
                'mata_kuliah' => sprintf('Blok Kalender %02d', $index),
                'sumber' => $index === 1 ? Schedule::SUMBER_OVERRIDE : Schedule::SUMBER_SEED,
            ]);
        }

        $this->schedule($roomB, [
            'hari' => 'Selasa',
            'mata_kuliah' => 'Jadwal Ruangan Lain',
        ]);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.schedules.index', ['view' => 'kalender']))
            ->assertOk()
            ->assertSee('GU 101')
            ->assertSee('Blok Kalender 01')
            ->assertSee('Blok Kalender 18')
            ->assertDontSee('Jadwal Ruangan Lain')
            ->assertSee('17.00–17.10 WIB')
            ->assertSee('Impor XLSX')
            ->assertDontSee('Impor dari Learning');

        // Filter hari & pencarian di mode kalender
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('admin.schedules.index', [
                'view' => 'kalender',
                'room_id' => $roomA->id,
                'hari' => 'Senin',
                'cari' => 'Blok Kalender 18',
            ]))
            ->assertOk()
            ->assertSee('Blok Kalender 18')
            ->assertDontSee('Blok Kalender 01');
    }

    public function test_index_shows_the_rerun_classification_note(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->withSession(['status' => 'Jadwal berhasil diperbarui. '.self::CATATAN])
            ->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('Jalankan ulang klasifikasi dari Dashboard');
    }

    private function admin(): AdminAccount
    {
        return AdminAccount::create([
            'nama' => 'Admin Uji',
            'email' => 'admin.uji@smartspace.polibatam.ac.id',
            'password_hash' => Hash::make('rahasia-uji-123'),
        ]);
    }

    private function room(array $attributes = []): Room
    {
        return Room::create(array_merge([
            'nama_ruangan' => 'GU 101',
            'kapasitas' => 30,
            'lokasi' => 'Gedung Uji Lantai 1',
            'status' => 'tersedia',
        ], $attributes));
    }

    private function schedule(Room $room, array $attributes = []): Schedule
    {
        return Schedule::create(array_merge([
            'room_id' => $room->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'mata_kuliah' => 'Mata Kuliah Uji 1',
        ], $attributes));
    }

    private function payload(Room $room, array $override = []): array
    {
        return array_merge([
            'room_id' => $room->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'mata_kuliah' => 'Mata Kuliah Uji 1',
        ], $override);
    }

    private function hasilKlasifikasi(Room $room, Schedule $schedule, int $jumlah): void
    {
        for ($i = 0; $i < $jumlah; $i++) {
            DB::table('classification_results')->insert([
                'room_id' => $room->id,
                'schedule_id' => $schedule->id,
                'tanggal' => '2026-10-0'.(5 + $i),
                'waktu_mulai' => '08:00:00',
                'waktu_selesai' => '10:00:00',
                'status' => 'sesuai_jadwal',
                'menit_terjadwal' => 120,
                'menit_terpakai' => 120,
                'utilisasi_pct' => 100.00,
                'rule_id' => 'R01',
                'penjelasan' => 'Sesi berlangsung sesuai jadwal',
                'computed_at' => now(),
            ]);
        }
    }
}
