<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\ScheduleChange;
use Database\Seeders\ScheduleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ImporJadwalXlsxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_only_admin_guard_can_access_xlsx_import_endpoints(): void
    {
        $mahasiswa = MahasiswaAccount::create([
            'nim' => '3312501099',
            'password_hash' => Hash::make('password-uji-123'),
        ]);

        $this->get(route('admin.schedules.import.template'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.schedules.import.preview'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.schedules.import.store'))->assertRedirect(route('admin.login'));

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get(route('admin.schedules.import.template'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->post(route('admin.schedules.import.preview'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_non_xlsx_and_oversized_files_are_rejected(): void
    {
        $admin = $this->admin();

        $csvFile = UploadedFile::fake()->create('jadwal.csv', 10, 'text/csv');
        $this->actingAs($admin, 'admin')
            ->from(route('admin.schedules.index'))
            ->post(route('admin.schedules.import.preview'), ['berkas_xlsx' => $csvFile])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHasErrors(['berkas_xlsx']);

        $oversizedXlsx = UploadedFile::fake()->create(
            'jadwal-besar.xlsx',
            2049,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        $this->actingAs($admin, 'admin')
            ->from(route('admin.schedules.index'))
            ->post(route('admin.schedules.import.preview'), ['berkas_xlsx' => $oversizedXlsx])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHasErrors(['berkas_xlsx']);
    }

    public function test_admin_can_download_xlsx_template_and_see_import_button(): void
    {
        Room::create(['nama_ruangan' => 'GU 702', 'status' => 'tersedia']);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('Impor XLSX')
            ->assertSee('Unduh contoh template .xlsx');

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.schedules.import.template'));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );
    }

    public function test_preview_reports_accurate_excel_row_numbers_and_reasons_for_mixed_rows(): void
    {
        $room = Room::create(['nama_ruangan' => 'GU 702', 'status' => 'tersedia']);
        Schedule::create([
            'room_id' => $room->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'mata_kuliah' => 'Jadwal Eksisting',
            'sumber' => Schedule::SUMBER_SEED,
        ]);

        $file = $this->makeXlsxUpload([
            ['Ruangan', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Mata Kuliah', 'Kelas', 'Dosen', 'Shift'],
            [' gu 702 ', 'Jumat', '10:00', '12:00', 'Valid Pertama', 'IF-3A', 'Dosen 1', 'Pagi'], // baris 2: valid (case-insensitive + Jumat -> Jum'at)
            ['GU 702', 'Selasa', '08:05', '09:00', 'Bukan Kelipatan 10', '', '', ''], // baris 3: bukan kelipatan 10 menit
            ['GU 702', 'Rabu', '06:30', '08:00', 'Terlalu Pagi', '', '', ''], // baris 4: luar 07:00-23:00
            ['GU 702', 'Minggu', '10:00', '12:00', 'Hari Salah', '', '', ''], // baris 5: hari tidak valid
            ['GU 702', 'Senin', '09:00', '11:00', 'Bentrok DB', '', '', ''], // baris 6: bentrok DB
            ['GU 702', "Jum'at", '11:00', '13:00', 'Bentrok Internal', '', '', ''], // baris 7: bentrok dengan baris 2
        ]);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.schedules.import.preview'), ['berkas_xlsx' => $file])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('impor_jadwal_pratinjau');

        $pratinjau = session('impor_jadwal_pratinjau');

        $this->assertSame(6, $pratinjau['total_baris']);
        $this->assertSame(1, $pratinjau['jumlah_valid']);
        $this->assertSame(5, $pratinjau['jumlah_tidak_valid']);

        $barisByNo = collect($pratinjau['baris'])->keyBy('baris');
        $this->assertSame('tambah', $barisByNo[2]['status']);
        $this->assertSame("Jum'at", $barisByNo[2]['hari']);
        $this->assertSame('tidak_valid', $barisByNo[3]['status']);
        $this->assertStringContainsString('kelipatan 10 menit', $barisByNo[3]['pesan']);
        $this->assertSame('tidak_valid', $barisByNo[4]['status']);
        $this->assertStringContainsString('07:00–23:00', $barisByNo[4]['pesan']);
        $this->assertSame('tidak_valid', $barisByNo[5]['status']);
        $this->assertStringContainsString('Hari', $barisByNo[5]['pesan']);
        $this->assertSame('tidak_valid', $barisByNo[6]['status']);
        $this->assertStringContainsString('database', $barisByNo[6]['pesan']);
        $this->assertSame('tidak_valid', $barisByNo[7]['status']);
        $this->assertStringContainsString('baris 2', $barisByNo[7]['pesan']);
    }

    public function test_import_is_idempotent_protects_override_unless_confirmed_and_logs_changes(): void
    {
        $admin = $this->admin();
        $room = Room::create(['nama_ruangan' => 'TA 101', 'status' => 'tersedia']);

        $seedSchedule = Schedule::create([
            'room_id' => $room->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'mata_kuliah' => 'Kuliah Seed Lama',
            'sumber' => Schedule::SUMBER_SEED,
        ]);

        $overrideSchedule = Schedule::create([
            'room_id' => $room->id,
            'hari' => 'Selasa',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'mata_kuliah' => 'Kuliah Override Admin',
            'sumber' => Schedule::SUMBER_OVERRIDE,
        ]);

        // Sisipkan hasil klasifikasi lampau untuk memastikan tidak tersentuh
        DB::table('classification_results')->insert([
            'room_id' => $room->id,
            'schedule_id' => $seedSchedule->id,
            'tanggal' => '2026-10-12',
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'status' => 'sesuai_jadwal',
            'menit_terjadwal' => 120,
            'menit_terpakai' => 100,
            'utilisasi_pct' => 83.33,
            'rule_id' => 'R01',
            'penjelasan' => 'Hasil klasifikasi lampau.',
            'computed_at' => now(),
        ]);

        $file = $this->makeXlsxUpload([
            ['Ruangan', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Mata Kuliah', 'Kelas', 'Dosen', 'Shift'],
            ['TA 101', 'Senin', '08:00', '10:00', 'Kuliah Seed Baru', 'IF-1A', '', ''], // perbarui seed
            ['TA 101', 'Selasa', '08:00', '10:00', 'Kuliah Timpa Override', 'IF-1B', '', ''], // konflik override
            ['TA 101', 'Rabu', '10:00', '12:00', 'Kuliah Baru', 'IF-1C', '', ''], // tambah baru
        ]);

        // 1) Pratinjau & simpan TANPA mencentang timpa_override
        $this->actingAs($admin, 'admin')
            ->post(route('admin.schedules.import.preview'), ['berkas_xlsx' => $file])
            ->assertRedirect(route('admin.schedules.index'));

        $pratinjau = session('impor_jadwal_pratinjau');
        $this->assertSame(2, $pratinjau['jumlah_valid']);
        $this->assertSame(1, $pratinjau['jumlah_konflik_override']);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.schedules.import.store'), [])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('status', fn (string $msg) => str_contains($msg, 'klasifikasi'));

        $this->assertDatabaseHas('schedules', [
            'id' => $seedSchedule->id,
            'mata_kuliah' => 'Kuliah Seed Baru',
            'sumber' => Schedule::SUMBER_SEED,
        ]);
        $this->assertDatabaseHas('schedules', [
            'id' => $overrideSchedule->id,
            'mata_kuliah' => 'Kuliah Override Admin',
            'sumber' => Schedule::SUMBER_OVERRIDE,
        ]);
        $this->assertDatabaseHas('schedules', [
            'room_id' => $room->id,
            'hari' => 'Rabu',
            'jam_mulai' => '10:00:00',
            'mata_kuliah' => 'Kuliah Baru',
        ]);
        $this->assertDatabaseCount('schedules', 3);
        $this->assertDatabaseCount('classification_results', 1);
        $this->assertSame(2, ScheduleChange::where('aksi', 'impor_xlsx')->where('admin_id', $admin->id)->count());

        // 2) Unggah ulang & simpan DENGAN mencentang timpa_override
        $file2 = $this->makeXlsxUpload([
            ['Ruangan', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Mata Kuliah', 'Kelas', 'Dosen', 'Shift'],
            ['TA 101', 'Selasa', '08:00', '10:00', 'Kuliah Timpa Override', 'IF-1B', '', ''],
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.schedules.import.preview'), ['berkas_xlsx' => $file2])
            ->assertRedirect(route('admin.schedules.index'));

        $this->actingAs($admin, 'admin')
            ->post(route('admin.schedules.import.store'), ['timpa_override' => '1'])
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseHas('schedules', [
            'id' => $overrideSchedule->id,
            'mata_kuliah' => 'Kuliah Timpa Override',
        ]);
        $this->assertSame(3, ScheduleChange::where('aksi', 'impor_xlsx')->count());
    }

    public function test_manual_crud_sets_override_and_logs_to_schedule_changes_and_seeder_respects_override(): void
    {
        $admin = $this->admin();
        $room = Room::create(['nama_ruangan' => 'GU 702', 'status' => 'tersedia']);

        // Create via controller -> sumber = override + schedule_changes (tambah)
        $this->actingAs($admin, 'admin')
            ->post(route('admin.schedules.store'), [
                'room_id' => $room->id,
                'hari' => 'Senin',
                'jam_mulai' => '08:00',
                'jam_selesai' => '10:00',
                'mata_kuliah' => 'Manual Admin',
            ])
            ->assertRedirect(route('admin.schedules.index'));

        $schedule = Schedule::firstOrFail();
        $this->assertSame(Schedule::SUMBER_OVERRIDE, $schedule->sumber);
        $this->assertDatabaseHas('schedule_changes', [
            'schedule_id' => $schedule->id,
            'aksi' => 'tambah',
            'admin_id' => $admin->id,
        ]);

        // Update via controller -> schedule_changes (ubah)
        $this->actingAs($admin, 'admin')
            ->put(route('admin.schedules.update', $schedule), [
                'room_id' => $room->id,
                'hari' => 'Senin',
                'jam_mulai' => '08:00',
                'jam_selesai' => '10:00',
                'mata_kuliah' => 'Manual Admin Revisi',
            ])
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseHas('schedule_changes', [
            'schedule_id' => $schedule->id,
            'aksi' => 'ubah',
            'admin_id' => $admin->id,
        ]);

        // Delete via controller -> schedule_changes (hapus)
        $this->actingAs($admin, 'admin')
            ->delete(route('admin.schedules.destroy', $schedule))
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseHas('schedule_changes', [
            'room_id' => $room->id,
            'aksi' => 'hapus',
            'admin_id' => $admin->id,
        ]);

        // Test ScheduleSeeder tidak menimpa slot override
        $this->seed(ScheduleSeeder::class);
        $firstSeed = Schedule::firstOrFail();
        $firstSeed->update([
            'mata_kuliah' => 'Diubah Manual Admin',
            'sumber' => Schedule::SUMBER_OVERRIDE,
        ]);

        $this->seed(ScheduleSeeder::class);
        $this->assertDatabaseHas('schedules', [
            'id' => $firstSeed->id,
            'mata_kuliah' => 'Diubah Manual Admin',
            'sumber' => Schedule::SUMBER_OVERRIDE,
        ]);
    }

    private function admin(): AdminAccount
    {
        return AdminAccount::create([
            'nama' => 'Admin Impor',
            'email' => 'admin.impor@smartspace.polibatam.ac.id',
            'password_hash' => Hash::make('password-uji-123'),
        ]);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function makeXlsxUpload(array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'test_impor_').'.xlsx';
        $writer = new Writer();
        $writer->openToFile($path);

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return new UploadedFile(
            $path,
            'jadwal-uji.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }
}
