<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AkunAdminTest extends TestCase
{
    use RefreshDatabase;

    private const SANDI_LAMA = 'KataSandiLama1';

    private const SANDI_BARU = 'KataSandiBaru2';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_tamu_dan_mahasiswa_ditolak_untuk_halaman_dan_aksi_akun(): void
    {
        $this->get(route('admin.accounts.index'))->assertRedirect(route('admin.login'));
        $this->put(route('admin.accounts.profile'), ['nama' => 'X', 'email' => 'x@smartspace.polibatam.ac.id'])
            ->assertRedirect(route('admin.login'));
        $this->put(route('admin.accounts.password'), [])->assertRedirect(route('admin.login'));

        $mahasiswa = MahasiswaAccount::create(['nim' => '9999999999', 'password_hash' => Hash::make('password-uji-123')]);
        $this->actingAs($mahasiswa, 'mahasiswa')->get(route('admin.accounts.index'))->assertRedirect(route('admin.login'));
    }

    public function test_halaman_akun_menampilkan_profil_kata_sandi_dan_sesi(): void
    {
        $admin = $this->admin(['nama' => 'Admin Uji Halaman']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.accounts.index'))
            ->assertOk()
            ->assertSee('Pengaturan akun')
            ->assertSee('Kelola profil dan kata sandi Anda.')
            ->assertSee('Admin Uji Halaman')
            ->assertSee('Ganti kata sandi')
            ->assertSee('Simpan profil')
            ->assertSee('Minimal 8 karakter')
            ->assertSee('Ada huruf dan angka')
            ->assertSee('Sesi');
    }

    public function test_ubah_nama_tanpa_mengubah_email_tidak_butuh_kata_sandi(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.accounts.profile'), ['_bagian' => 'profil', 'nama' => 'Nama Baru Uji', 'email' => $admin->email])
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHas('status', 'Profil berhasil diperbarui.');

        $this->assertSame('Nama Baru Uji', $admin->fresh()->nama);
    }

    public function test_ubah_email_tanpa_kata_sandi_saat_ini_ditolak(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.accounts.index'))
            ->put(route('admin.accounts.profile'), ['_bagian' => 'profil', 'nama' => 'Admin Uji', 'email' => 'baru@smartspace.polibatam.ac.id'])
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini wajib diisi untuk mengubah email']);

        $this->assertSame('admin.uji@smartspace.polibatam.ac.id', $admin->fresh()->email);
    }

    public function test_ubah_email_dengan_kata_sandi_salah_ditolak_dan_email_tidak_berubah(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.accounts.index'))
            ->put(route('admin.accounts.profile'), [
                '_bagian' => 'profil',
                'nama' => 'Admin Uji',
                'email' => 'baru@smartspace.polibatam.ac.id',
                'current_password' => 'bukan-kata-sandinya',
            ])
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini salah']);

        $this->assertSame('admin.uji@smartspace.polibatam.ac.id', $admin->fresh()->email);
    }

    public function test_ubah_email_dengan_kata_sandi_benar_berhasil_dan_disimpan_huruf_kecil(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.accounts.profile'), [
                '_bagian' => 'profil',
                'nama' => 'Admin Uji',
                'email' => 'Baru.Admin@Smartspace.Polibatam.ac.id',
                'current_password' => self::SANDI_LAMA,
            ])
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHas('status', 'Profil berhasil diperbarui.');

        $this->assertSame('baru.admin@smartspace.polibatam.ac.id', $admin->fresh()->email);
    }

    public function test_email_harus_unik_tetapi_email_sendiri_boleh_dipertahankan(): void
    {
        $admin = $this->admin();
        $this->admin(['nama' => 'Admin Lain', 'email' => 'lain@smartspace.polibatam.ac.id']);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.accounts.index'))
            ->put(route('admin.accounts.profile'), [
                '_bagian' => 'profil',
                'nama' => 'Admin Uji',
                'email' => 'lain@smartspace.polibatam.ac.id',
                'current_password' => self::SANDI_LAMA,
            ])
            ->assertSessionHasErrors(['email' => 'Email sudah dipakai akun lain']);

        $this->put(route('admin.accounts.profile'), ['_bagian' => 'profil', 'nama' => 'Admin Uji 2', 'email' => $admin->email])
            ->assertSessionHasNoErrors();
        $this->assertSame('Admin Uji 2', $admin->fresh()->nama);
    }

    public function test_validasi_profil_mengembalikan_pesan_berbahasa_indonesia(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin');

        $kasus = [
            [['nama' => '', 'email' => $admin->email], 'nama', 'Nama wajib diisi'],
            [['nama' => str_repeat('a', 101), 'email' => $admin->email], 'nama', 'Nama maksimal 100 karakter'],
            [['nama' => 'Admin Uji', 'email' => ''], 'email', 'Email wajib diisi'],
            [['nama' => 'Admin Uji', 'email' => 'bukan-email'], 'email', 'Format email tidak valid'],
        ];

        foreach ($kasus as [$isi, $kolom, $pesan]) {
            $this->from(route('admin.accounts.index'))
                ->put(route('admin.accounts.profile'), $isi + ['_bagian' => 'profil'])
                ->assertSessionHasErrors([$kolom => $pesan]);
        }

        $this->assertSame('Admin Uji', $admin->fresh()->nama);
    }

    public function test_ganti_kata_sandi_berhasil_disimpan_sebagai_hash(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.accounts.password'), $this->isiSandi())
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHas('status', 'Kata sandi berhasil diganti. Sesi di perangkat lain telah berakhir.');

        $baru = $admin->fresh();
        $this->assertNotSame(self::SANDI_BARU, $baru->password_hash);
        $this->assertTrue(Hash::check(self::SANDI_BARU, $baru->password_hash));
        $this->assertFalse(Hash::check(self::SANDI_LAMA, $baru->password_hash));
    }

    public function test_kata_sandi_saat_ini_salah_tidak_mengubah_apa_pun(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.accounts.index'))
            ->put(route('admin.accounts.password'), $this->isiSandi(['current_password' => 'bukan-kata-sandinya']))
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini salah']);

        $this->assertTrue(Hash::check(self::SANDI_LAMA, $admin->fresh()->password_hash));
    }

    public function test_validasi_kata_sandi_baru_mengembalikan_pesan_berbahasa_indonesia(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin');

        $kasus = [
            [['current_password' => ''], 'current_password', 'Kata sandi saat ini wajib diisi'],
            [['password' => 'Ab1', 'password_confirmation' => 'Ab1'], 'password', 'Kata sandi baru minimal 8 karakter'],
            [['password' => 'hanyahuruf', 'password_confirmation' => 'hanyahuruf'], 'password', 'Kata sandi baru harus memuat huruf dan angka'],
            [['password' => '12345678', 'password_confirmation' => '12345678'], 'password', 'Kata sandi baru harus memuat huruf dan angka'],
            [['password' => self::SANDI_LAMA, 'password_confirmation' => self::SANDI_LAMA], 'password', 'Kata sandi baru tidak boleh sama dengan kata sandi saat ini'],
            [['password_confirmation' => 'KataSandiLain3'], 'password_confirmation', 'Konfirmasi tidak sama dengan kata sandi baru'],
            [['password_confirmation' => ''], 'password_confirmation', 'Konfirmasi kata sandi baru wajib diisi'],
        ];

        foreach ($kasus as [$ubah, $kolom, $pesan]) {
            $this->from(route('admin.accounts.index'))
                ->put(route('admin.accounts.password'), $this->isiSandi($ubah))
                ->assertSessionHasErrors([$kolom => $pesan]);
        }

        $this->assertTrue(Hash::check(self::SANDI_LAMA, $admin->fresh()->password_hash));
    }

    public function test_percobaan_kata_sandi_salah_dibatasi_lima_kali(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin');

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('admin.accounts.index'))
                ->put(route('admin.accounts.password'), $this->isiSandi(['current_password' => 'salah-terus']))
                ->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini salah']);
        }

        $this->from(route('admin.accounts.index'))
            ->put(route('admin.accounts.password'), $this->isiSandi())
            ->assertSessionHasErrors('current_password');

        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('current_password'));
        $this->assertTrue(Hash::check(self::SANDI_LAMA, $admin->fresh()->password_hash));
    }

    public function test_sesi_di_perangkat_lain_berakhir_setelah_kata_sandi_diganti(): void
    {
        $admin = $this->admin();
        $hashLama = $admin->password_hash;

        $this->actingAs($admin, 'admin')
            ->put(route('admin.accounts.password'), $this->isiSandi())
            ->assertRedirect(route('admin.accounts.index'));

        $this->assertNotSame($hashLama, $admin->fresh()->password_hash);

        // Perangkat lain: sesinya masih memegang hash kata sandi lama.
        $this->perangkatBaru($admin->fresh(), $hashLama)
            ->get(route('admin.rooms.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_perangkat_yang_mengganti_kata_sandi_tetap_masuk(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.accounts.password'), $this->isiSandi())
            ->assertRedirect(route('admin.accounts.index'));

        $hashBaru = $admin->fresh()->password_hash;

        // Sesinya memegang hash baru, jadi tetap diterima.
        $this->perangkatBaru($admin->fresh(), $hashBaru)
            ->get(route('admin.rooms.index'))
            ->assertOk();
    }

    /**
     * Mensimulasikan perangkat yang berbeda: penjaga autentikasi dan sesi dimulai dari nol,
     * lalu masuk sebagai admin dengan sesi yang memegang hash kata sandi tertentu.
     * Tanpa reset ini, penjaga yang sudah keluar pada permintaan sebelumnya ikut terbawa.
     */
    private function perangkatBaru(AdminAccount $admin, string $hashDiSesi): self
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->actingAs($admin, 'admin')
            ->withSession(['password_hash_admin' => $hashDiSesi]);
    }

    public function test_kata_sandi_tidak_disimpan_di_input_lama_sesi_saat_validasi_gagal(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.accounts.index'))
            ->put(route('admin.accounts.password'), $this->isiSandi(['current_password' => 'bukan-kata-sandinya']))
            ->assertSessionMissing('_old_input.current_password')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');
    }

    public function test_pesan_salah_kata_sandi_tampil_tepat_sekali_di_panel_yang_benar(): void
    {
        $admin = $this->admin();

        $htmlProfil = $this->actingAs($admin, 'admin')
            ->followingRedirects()
            ->from(route('admin.accounts.index'))
            ->put(route('admin.accounts.profile'), [
                '_bagian' => 'profil',
                'nama' => 'Admin Uji',
                'email' => 'baru@smartspace.polibatam.ac.id',
                'current_password' => 'bukan-kata-sandinya',
            ])
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($htmlProfil, 'Kata sandi saat ini salah'));
        $this->assertStringContainsString('id="profil-current-password-error"', $htmlProfil);

        $htmlSandi = $this->followingRedirects()
            ->from(route('admin.accounts.index'))
            ->put(route('admin.accounts.password'), $this->isiSandi(['_bagian' => 'sandi', 'current_password' => 'bukan-kata-sandinya']))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($htmlSandi, 'Kata sandi saat ini salah'));
        $this->assertStringContainsString('id="sandi-saat-ini-error"', $htmlSandi);
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function admin(array $atribut = []): AdminAccount
    {
        return AdminAccount::create(array_merge([
            'nama' => 'Admin Uji',
            'email' => 'admin.uji@smartspace.polibatam.ac.id',
            'password_hash' => Hash::make(self::SANDI_LAMA),
        ], $atribut));
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isiSandi(array $ubah = []): array
    {
        return array_merge([
            '_bagian' => 'sandi',
            'current_password' => self::SANDI_LAMA,
            'password' => self::SANDI_BARU,
            'password_confirmation' => self::SANDI_BARU,
        ], $ubah);
    }
}
