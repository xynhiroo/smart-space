<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use Database\Seeders\AccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AkunCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $csvTestPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->csvTestPath = storage_path('app/akun_mahasiswa_uji_test.csv');
        if (File::exists($this->csvTestPath)) {
            File::delete($this->csvTestPath);
        }
    }

    protected function tearDown(): void
    {
        if (File::exists($this->csvTestPath)) {
            File::delete($this->csvTestPath);
        }

        parent::tearDown();
    }

    public function test_buat_admin_berhasil_membuat_akun_baru_dengan_opsi(): void
    {
        $this->artisan('smartspace:buat-admin', [
            '--nama' => 'Admin Lab Baru',
            '--email' => 'Admin.Lab@smartspace.polibatam.ac.id',
            '--password' => 'rahasia123',
        ])
            ->expectsOutputToContain('Akun admin berhasil dibuat.')
            ->assertSuccessful();

        $admin = AdminAccount::where('email', 'admin.lab@smartspace.polibatam.ac.id')->first();
        $this->assertNotNull($admin);
        $this->assertSame('Admin Lab Baru', $admin->nama);
        $this->assertTrue(Hash::check('rahasia123', $admin->password_hash));
    }

    public function test_buat_admin_mendukung_input_interaktif(): void
    {
        $this->artisan('smartspace:buat-admin')
            ->expectsQuestion('Nama lengkap admin', 'Admin Interaktif')
            ->expectsQuestion('Email login admin', 'interaktif@smartspace.polibatam.ac.id')
            ->expectsQuestion('Kata sandi admin', 'passwordaman123')
            ->expectsOutputToContain('Akun admin berhasil dibuat.')
            ->assertSuccessful();

        $this->assertDatabaseHas('admin_accounts', [
            'nama' => 'Admin Interaktif',
            'email' => 'interaktif@smartspace.polibatam.ac.id',
        ]);
    }

    public function test_buat_admin_menolak_email_duplikat(): void
    {
        $this->seed(AccountSeeder::class);

        $this->artisan('smartspace:buat-admin', [
            '--nama' => 'Admin Duplikat',
            '--email' => 'admin@smartspace.polibatam.ac.id',
            '--password' => 'rahasia123',
        ])
            ->expectsOutputToContain('Email sudah terdaftar di tabel admin_accounts.')
            ->assertFailed();

        $this->assertSame(1, AdminAccount::where('email', 'admin@smartspace.polibatam.ac.id')->count());
    }

    public function test_buat_admin_memvalidasi_panjang_password(): void
    {
        $this->artisan('smartspace:buat-admin', [
            '--nama' => 'Admin Sandi Pendek',
            '--email' => 'pendek@smartspace.polibatam.ac.id',
            '--password' => '1234567',
        ])
            ->expectsOutputToContain('Kata sandi minimal 8 karakter.')
            ->assertFailed();

        $this->assertDatabaseMissing('admin_accounts', [
            'email' => 'pendek@smartspace.polibatam.ac.id',
        ]);

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->artisan('smartspace:buat-admin', [
                '--nama' => 'Admin Prod Sandi Pendek',
                '--email' => 'prod.pendek@smartspace.polibatam.ac.id',
                '--password' => '12345678901',
            ])
                ->expectsOutputToContain('Kata sandi minimal 12 karakter.')
                ->assertFailed();
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_generate_mahasiswa_1000_idempoten_ekspor_csv_login_dan_bersihkan(): void
    {
        $this->seed(AccountSeeder::class);

        // 1. Generate 1.000 akun dan ekspor CSV
        $this->artisan('smartspace:generate-mahasiswa', [
            '--jumlah' => 1000,
            '--ekspor' => 'akun_mahasiswa_uji_test.csv',
        ])
            ->expectsOutputToContain('1000 akun mahasiswa baru disisipkan')
            ->assertSuccessful();

        $this->assertSame(1000, MahasiswaAccount::where('nim', 'like', '331259%')->count());
        $this->assertDatabaseHas('mahasiswa_accounts', ['nim' => '3312590001']);
        $this->assertDatabaseHas('mahasiswa_accounts', ['nim' => '3312591000']);

        // 2. Verifikasi CSV (1 header + 1000 baris data = 1001 baris)
        $this->assertFileExists($this->csvTestPath);
        $barisCsv = file($this->csvTestPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $this->assertIsArray($barisCsv);
        $this->assertCount(1001, $barisCsv);
        $this->assertSame('nim,password', $barisCsv[0]);
        $this->assertSame('3312590001,password123', $barisCsv[1]);
        $this->assertSame('3312591000,password123', $barisCsv[1000]);

        // 3. Idempoten saat dijalankan ulang
        $this->artisan('smartspace:generate-mahasiswa', [
            '--jumlah' => 1000,
        ])
            ->expectsOutputToContain('0 akun mahasiswa baru disisipkan (awalan 331259), 1000 dilewati karena sudah ada.')
            ->assertSuccessful();

        $this->assertSame(1000, MahasiswaAccount::where('nim', 'like', '331259%')->count());

        // 4. Berhasil login dengan salah satu NIM hasil generate
        $this->post(route('mahasiswa.login.store'), [
            'nim' => '3312590001',
            'password' => 'password123',
        ])->assertRedirect(route('mahasiswa.home'));

        $this->assertAuthenticatedAs(
            MahasiswaAccount::where('nim', '3312590001')->firstOrFail(),
            'mahasiswa'
        );

        // 5. Opsi --bersihkan menghapus akun uji tanpa menyentuh akun bawaan seeder
        $this->artisan('smartspace:generate-mahasiswa', [
            '--bersihkan' => true,
        ])
            ->expectsOutputToContain('Berhasil menghapus 1000 akun mahasiswa uji dengan awalan 331259.')
            ->assertSuccessful();

        $this->assertSame(0, MahasiswaAccount::where('nim', 'like', '331259%')->count());
        $this->assertDatabaseHas('mahasiswa_accounts', ['nim' => '3312501036']);
        $this->assertDatabaseHas('mahasiswa_accounts', ['nim' => '3312501059']);
        $this->assertDatabaseHas('mahasiswa_accounts', ['nim' => '3312501001']);
    }

    public function test_generate_mahasiswa_ditolak_di_production_tanpa_force(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->artisan('smartspace:generate-mahasiswa', [
                '--jumlah' => 5,
            ])
                ->expectsOutputToContain('Perintah ini ditolak di environment production.')
                ->assertFailed();

            $this->assertSame(0, MahasiswaAccount::where('nim', 'like', '331259%')->count());

            $this->artisan('smartspace:generate-mahasiswa', [
                '--jumlah' => 5,
                '--force' => true,
            ])->assertSuccessful();

            $this->assertSame(5, MahasiswaAccount::where('nim', 'like', '331259%')->count());
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
