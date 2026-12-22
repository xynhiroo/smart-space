<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use App\Models\Room;
use Database\Seeders\AccountSeeder;
use Database\Seeders\ThresholdSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UiFoundationAndRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(AccountSeeder::class);
        $this->seed(ThresholdSettingSeeder::class);
    }

    public function test_landing_page_renders_with_indonesian_locale(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertSee('Smart Space')
            ->assertSee(route('mahasiswa.login'), false)
            ->assertSee(route('admin.login'), false);
    }

    public function test_login_pages_render_properly(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertSee('Masuk Admin');

        $this->get(route('mahasiswa.login'))
            ->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertSee('Masuk Mahasiswa');
    }

    public function test_admin_dashboard_renders_without_stat_card_type_error(): void
    {
        $admin = AdminAccount::firstOrFail();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard analitik')
            ->assertSee('Total Sesi')
            ->assertSee('Sesuai jadwal')
            ->assertSee('Kosong meski terjadwal')
            ->assertSee('Dipakai di luar jadwal')
            ->assertSee('Rata-rata utilisasi');
    }

    public function test_admin_rooms_index_uses_native_confirm_dialog(): void
    {
        $admin = AdminAccount::firstOrFail();
        $room = Room::create([
            'nama_ruangan' => 'Lab Audit IMK',
            'kapasitas' => 40,
            'lokasi' => 'Gedung Utama Lantai 3',
            'status' => 'tersedia',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.rooms.index'))
            ->assertOk()
            ->assertSee('Lab Audit IMK')
            ->assertSee('<dialog', false)
            ->assertSee('id="delete-room-' . $room->id . '"', false);

        $this->assertStringNotContainsString('onsubmit="return confirm(', $response->getContent());
    }

    public function test_mahasiswa_home_renders_properly(): void
    {
        $mahasiswa = MahasiswaAccount::firstOrFail();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get(route('mahasiswa.home'))
            ->assertOk()
            ->assertSee('Status Ruangan')
            ->assertSee($mahasiswa->nim);
    }

    public function test_error_pages_render_heading_description_icon_and_actions(): void
    {
        $this->get('/halaman-yang-tidak-tersedia-sama-sekali')
            ->assertStatus(404)
            ->assertSee('404')
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Beranda')
            ->assertSee('<svg', false);

        Route::middleware('web')->get('/_test-403-ui', fn () => abort(403));

        $this->get('/_test-403-ui')
            ->assertStatus(403)
            ->assertSee('403')
            ->assertSee('Akses Ditolak')
            ->assertSee('Kembali ke Beranda')
            ->assertSee('<svg', false);
    }

    public function test_validation_messages_use_indonesian_locale(): void
    {
        $admin = AdminAccount::firstOrFail();

        $response = $this->actingAs($admin, 'admin')
            ->from(route('admin.rooms.create'))
            ->post(route('admin.rooms.store'), [
                'nama_ruangan' => '',
                'status' => 'tersedia',
            ]);

        $response->assertRedirect(route('admin.rooms.create'));
        $response->assertSessionHasErrors('nama_ruangan');

        $errors = session('errors')->get('nama_ruangan');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('wajib diisi', $errors[0]);
    }
}
