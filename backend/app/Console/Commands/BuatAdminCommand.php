<?php

namespace App\Console\Commands;

use App\Models\AdminAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class BuatAdminCommand extends Command
{
    /**
     * Nama dan tanda tangan perintah console.
     *
     * @var string
     */
    protected $signature = 'smartspace:buat-admin
                            {--nama= : Nama lengkap admin}
                            {--email= : Email login admin}
                            {--password= : Kata sandi (opsional, jika kosong akan diminta lewat prompt rahasia)}';

    /**
     * Deskripsi perintah console.
     *
     * @var string
     */
    protected $description = 'Membuat akun Admin baru untuk Smart Space Analytics Platform';

    /**
     * Eksekusi perintah console.
     */
    public function handle(): int
    {
        $namaInput = $this->option('nama');
        $nama = is_string($namaInput) && trim($namaInput) !== ''
            ? trim($namaInput)
            : trim((string) $this->ask('Nama lengkap admin'));

        $emailInput = $this->option('email');
        $emailRaw = is_string($emailInput) && trim($emailInput) !== ''
            ? trim($emailInput)
            : trim((string) $this->ask('Email login admin'));
        $email = strtolower($emailRaw);

        $passwordInput = $this->option('password');
        $password = is_string($passwordInput) && $passwordInput !== ''
            ? $passwordInput
            : (string) $this->secret('Kata sandi admin');

        $minPassword = app()->isProduction() ? 12 : 8;

        $validator = Validator::make(
            [
                'nama' => $nama,
                'email' => $email,
                'password' => $password,
            ],
            [
                'nama' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:100', 'unique:admin_accounts,email'],
                'password' => ['required', 'string', "min:{$minPassword}"],
            ],
            [
                'nama.required' => 'Nama lengkap wajib diisi.',
                'nama.max' => 'Nama lengkap maksimal 100 karakter.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.max' => 'Email maksimal 100 karakter.',
                'email.unique' => 'Email sudah terdaftar di tabel admin_accounts.',
                'password.required' => 'Kata sandi wajib diisi.',
                'password.min' => "Kata sandi minimal {$minPassword} karakter.",
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $admin = AdminAccount::create([
            'nama' => $nama,
            'email' => $email,
            'password_hash' => Hash::make($password),
        ]);

        $this->info('Akun admin berhasil dibuat.');
        $this->table(
            ['ID', 'Nama', 'Email'],
            [[$admin->id, $admin->nama, $admin->email]]
        );

        return self::SUCCESS;
    }
}
