<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use Database\Seeders\AccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_seeder_throws_in_production_when_env_missing(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->expectException(RuntimeException::class);
            $this->artisan('db:seed', ['--class' => AccountSeeder::class, '--force' => true]);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_account_seeder_does_not_overwrite_existing_passwords(): void
    {
        $this->seed(AccountSeeder::class);

        $admin = AdminAccount::where('email', 'admin@smartspace.polibatam.ac.id')->firstOrFail();
        $admin->update(['password_hash' => Hash::make('password-baru-admin-123')]);

        $mahasiswa = MahasiswaAccount::where('nim', '3312501036')->firstOrFail();
        $mahasiswa->update(['password_hash' => Hash::make('password-baru-mhs-123')]);

        $this->seed(AccountSeeder::class);

        $this->assertTrue(Hash::check('password-baru-admin-123', $admin->fresh()->password_hash));
        $this->assertTrue(Hash::check('password-baru-mhs-123', $mahasiswa->fresh()->password_hash));
    }
}
