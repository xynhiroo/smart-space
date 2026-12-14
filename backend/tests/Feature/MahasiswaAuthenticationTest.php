<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class MahasiswaAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        RateLimiter::clear($this->rateLimitKey('3312501036'));
        RateLimiter::clear($this->rateLimitKey('3312501999'));
    }

    public function test_login_page_can_be_accessed_by_guest(): void
    {
        $this->get(route('mahasiswa.login'))
            ->assertOk()
            ->assertSee('Masuk Mahasiswa');
    }

    public function test_mahasiswa_can_login_with_valid_credentials(): void
    {
        $this->post(route('mahasiswa.login.store'), [
            'nim' => '3312501036',
            'password' => 'password123',
        ])->assertRedirect(route('mahasiswa.home'));

        $this->assertAuthenticatedAs(
            MahasiswaAccount::where('nim', '3312501036')->first(),
            'mahasiswa'
        );
    }

    public function test_wrong_password_fails_with_generic_message(): void
    {
        $this->from(route('mahasiswa.login'))->post(route('mahasiswa.login.store'), [
            'nim' => '3312501036',
            'password' => 'password-salah',
        ])
            ->assertRedirect(route('mahasiswa.login'))
            ->assertSessionHasErrors(['nim' => 'NIM atau password salah'])
            ->assertSessionHasInput('nim', '3312501036');

        $this->assertGuest('mahasiswa');
    }

    public function test_unknown_nim_fails_with_same_generic_message(): void
    {
        $this->from(route('mahasiswa.login'))->post(route('mahasiswa.login.store'), [
            'nim' => '3312501999',
            'password' => 'password123',
        ])
            ->assertRedirect(route('mahasiswa.login'))
            ->assertSessionHasErrors(['nim' => 'NIM atau password salah'])
            ->assertSessionHasInput('nim', '3312501999');

        $this->assertGuest('mahasiswa');
    }

    public function test_login_validation_errors_are_returned(): void
    {
        $this->from(route('mahasiswa.login'))->post(route('mahasiswa.login.store'), [
            'nim' => '',
            'password' => '',
        ])
            ->assertRedirect(route('mahasiswa.login'))
            ->assertSessionHasErrors([
                'nim' => 'NIM wajib diisi.',
                'password' => 'Password wajib diisi.',
            ]);

        $this->from(route('mahasiswa.login'))->post(route('mahasiswa.login.store'), [
            'nim' => 'abc123',
            'password' => 'password123',
        ])
            ->assertRedirect(route('mahasiswa.login'))
            ->assertSessionHasErrors(['nim' => 'NIM harus terdiri dari tepat 10 digit angka.']);
    }

    public function test_guest_accessing_mahasiswa_home_is_redirected_to_login(): void
    {
        $this->get(route('mahasiswa.home'))
            ->assertRedirect(route('mahasiswa.login'));
    }

    public function test_logout_ends_session_and_protects_mahasiswa_home(): void
    {
        $mahasiswa = MahasiswaAccount::where('nim', '3312501036')->firstOrFail();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->post(route('mahasiswa.logout'))
            ->assertRedirect(route('mahasiswa.login'));

        $this->assertGuest('mahasiswa');

        $this->get(route('mahasiswa.home'))
            ->assertRedirect(route('mahasiswa.login'));
    }

    public function test_authenticated_mahasiswa_opening_login_is_redirected_to_home(): void
    {
        $mahasiswa = MahasiswaAccount::where('nim', '3312501036')->firstOrFail();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get(route('mahasiswa.login'))
            ->assertRedirect(route('mahasiswa.home'));
    }

    public function test_rate_limiting_starts_after_repeated_failed_attempts(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('mahasiswa.login.store'), [
                'nim' => '3312501036',
                'password' => 'password-salah',
            ]);
        }

        $response = $this->from(route('mahasiswa.login'))->post(route('mahasiswa.login.store'), [
            'nim' => '3312501036',
            'password' => 'password-salah',
        ]);

        $response->assertRedirect(route('mahasiswa.login'))
            ->assertSessionHasErrors('nim')
            ->assertSessionHas('retry_after', function (mixed $value): bool {
                return is_numeric($value) && (int) $value > 0;
            });

        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk.',
            session('errors')->first('nim')
        );

        $loginPageResponse = $this->get(route('mahasiswa.login'));
        $loginPageResponse->assertOk()
            ->assertSee('Terlalu banyak percobaan. Coba lagi dalam');
    }

    public function test_mahasiswa_login_does_not_authenticate_admin_guard(): void
    {
        $this->post(route('mahasiswa.login.store'), [
            'nim' => '3312501036',
            'password' => 'password123',
        ])->assertRedirect(route('mahasiswa.home'));

        $this->assertAuthenticated('mahasiswa');
        $this->assertFalse(Auth::guard('admin')->check());
        $this->assertNotEquals(
            AdminAccount::where('email', 'admin@smartspace.polibatam.ac.id')->first()->getAuthIdentifier(),
            Auth::guard('mahasiswa')->id()
        );
    }

    public function test_admin_cannot_open_mahasiswa_ruangan_page(): void
    {
        $admin = AdminAccount::where('email', 'admin@smartspace.polibatam.ac.id')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->get(route('mahasiswa.home'))
            ->assertRedirect(route('mahasiswa.login'));
    }

    public function test_protected_mahasiswa_home_has_prevent_back_cache_headers(): void
    {
        $mahasiswa = MahasiswaAccount::where('nim', '3312501036')->firstOrFail();

        $response = $this->actingAs($mahasiswa, 'mahasiswa')
            ->get(route('mahasiswa.home'));

        $response->assertOk();
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertTrue(str_contains($cacheControl, 'no-store'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
        $this->assertSame('0', $response->headers->get('Expires'));
    }

    public function test_per_ip_rate_limit_returns_429_on_21st_login_attempt(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $nim = str_pad((string) (3312502000 + $i), 10, '0', STR_PAD_LEFT);
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
                ->post(route('mahasiswa.login.store'), [
                    'nim' => $nim,
                    'password' => 'password-salah',
                ]);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
            ->post(route('mahasiswa.login.store'), [
                'nim' => '3312502021',
                'password' => 'password-salah',
            ])
            ->assertStatus(429);
    }

    public function test_login_page_uses_generic_nim_placeholder_without_leaking_seeder_nim(): void
    {
        $this->get(route('mahasiswa.login'))
            ->assertOk()
            ->assertSee('placeholder="Masukkan NIM Anda"', false)
            ->assertDontSee('3312501036', false);
    }

    public function test_single_column_validation_error_renders_inline_only_without_top_alert(): void
    {
        $response = $this->followingRedirects()
            ->from(route('mahasiswa.login'))
            ->post(route('mahasiswa.login.store'), [
                'nim' => 'abc123',
                'password' => 'password123',
            ]);

        $response->assertOk()
            ->assertSee('id="nim-error"', false)
            ->assertSee('NIM harus terdiri dari tepat 10 digit angka.')
            ->assertDontSee('<ul class="space-y-1">', false);
    }

    public function test_wrong_credentials_renders_top_alert_without_duplicate_inline_error(): void
    {
        $response = $this->followingRedirects()
            ->from(route('mahasiswa.login'))
            ->post(route('mahasiswa.login.store'), [
                'nim' => '3312501036',
                'password' => 'password-salah',
            ]);

        $response->assertOk()
            ->assertSee('<ul class="space-y-1">', false)
            ->assertSee('NIM atau password salah')
            ->assertDontSee('id="nim-error"', false);
    }

    private function rateLimitKey(string $nim): string
    {
        return 'mahasiswa-login:'.$nim.'|127.0.0.1';
    }
}
