<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use Database\Seeders\AccountSeeder;
use Database\Seeders\ThresholdSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Ss309AuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(AccountSeeder::class);
        $this->seed(ThresholdSettingSeeder::class);
    }

    public function test_landing_page_memenuhi_scope_resmi_dan_bebas_data_fiktif(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('sensor', false)
            ->assertDontSee('Prediksi Risiko', false)
            ->assertDontSee('TA 201', false)
            ->assertDontSee('TA 202', false)
            ->assertDontSee('Live Monitoring', false)
            ->assertSee('GU 701')
            ->assertSee('Contoh ilustrasi, data simulasi');
    }

    public function test_layout_admin_tidak_memuat_sprint_2_atau_tautan_pager(): void
    {
        $admin = AdminAccount::firstOrFail();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Sprint 2', false)
            ->assertDontSee('href="#"', false)
            ->assertDontSee('Sistem Aktif', false)
            ->assertSee(route('admin.accounts.index'), false);
    }
}
