<?php

namespace Database\Seeders;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        [$email, $passAdmin, $passMhs] = $this->resolveSeedCredentials();

        AdminAccount::firstOrCreate(
            ['email' => $email],
            [
                'nama' => 'Admin Fasilitas IF',
                'password_hash' => Hash::make($passAdmin),
            ]
        );

        $mahasiswaList = [
            '3312501036',
            '3312501059',
            '3312501001',
        ];

        foreach ($mahasiswaList as $nim) {
            MahasiswaAccount::firstOrCreate(
                ['nim' => $nim],
                [
                    'password_hash' => Hash::make($passMhs),
                ]
            );
        }

        $this->command?->info('Data akun Admin dan Mahasiswa awal berhasil dibuat.');
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function resolveSeedCredentials(): array
    {
        $isProd = app()->isProduction();

        $email = $this->bacaEnv('ADMIN_SEED_EMAIL', $isProd ? null : 'admin@smartspace.polibatam.ac.id');
        $passAdmin = $this->bacaEnv('ADMIN_SEED_PASSWORD', $isProd ? null : 'admin12345');
        $passMhs = $this->bacaEnv('MAHASISWA_SEED_PASSWORD', $isProd ? null : 'password123');

        if ($isProd) {
            $emailValid = is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
            $passAdminValid = is_string($passAdmin) && strlen($passAdmin) >= 12;
            $passMhsValid = is_string($passMhs) && strlen($passMhs) >= 12;

            if (! $emailValid || ! $passAdminValid || ! $passMhsValid) {
                throw new RuntimeException(
                    'Seeder akun di production wajib memakai ADMIN_SEED_EMAIL yang valid serta ADMIN_SEED_PASSWORD dan MAHASISWA_SEED_PASSWORD (minimal 12 karakter).'
                );
            }
        }

        return [(string) $email, (string) $passAdmin, (string) $passMhs];
    }

    private function bacaEnv(string $key, ?string $default): ?string
    {
        $nilai = env($key);
        if ($nilai === null || trim((string) $nilai) === '') {
            return $default;
        }

        return trim((string) $nilai);
    }
}
