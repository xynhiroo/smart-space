<?php

namespace App\Services;

use App\Models\AdminAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pengaturan akun Admin yang sedang masuk (SS3-12): profil dan kata sandi.
 * Hanya mengubah akun yang diberikan pemanggil, tidak pernah akun lain.
 */
class AkunAdminService
{
    public const BATAS_PERCOBAAN = 5;

    public const DETIK_TUNGGU = 60;

    public function perbaruiProfil(AdminAccount $admin, string $nama, string $email, ?string $kataSandiSaatIni): void
    {
        $emailBaru = Str::lower(trim($email));

        // Email adalah pengenal login, jadi mengubahnya wajib membuktikan kata sandi saat ini.
        if ($emailBaru !== Str::lower($admin->email)) {
            $this->pastikanKataSandiSaatIni($admin, $kataSandiSaatIni);
        }

        $admin->forceFill([
            'nama' => trim($nama),
            'email' => $emailBaru,
        ])->save();
    }

    public function gantiKataSandi(AdminAccount $admin, string $kataSandiSaatIni, string $kataSandiBaru): void
    {
        $this->pastikanKataSandiSaatIni($admin, $kataSandiSaatIni);

        $admin->forceFill(['password_hash' => Hash::make($kataSandiBaru)])->save();

        // Sesi di perangkat lain berakhir lewat middleware AuthenticateSession pada rute admin.
        Auth::guard('admin')->logoutOtherDevices($kataSandiBaru);
    }

    private function pastikanKataSandiSaatIni(AdminAccount $admin, ?string $kataSandi): void
    {
        $kunci = 'akun-admin:'.$admin->getKey();

        if (RateLimiter::tooManyAttempts($kunci, self::BATAS_PERCOBAAN)) {
            $detik = RateLimiter::availableIn($kunci);

            throw ValidationException::withMessages([
                'current_password' => "Terlalu banyak percobaan. Coba lagi dalam {$detik} detik.",
            ]);
        }

        if ($kataSandi === null || $kataSandi === '' || ! Hash::check($kataSandi, $admin->getAuthPassword())) {
            RateLimiter::hit($kunci, self::DETIK_TUNGGU);

            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini salah',
            ]);
        }

        RateLimiter::clear($kunci);
    }
}
