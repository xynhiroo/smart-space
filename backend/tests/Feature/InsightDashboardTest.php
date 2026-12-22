<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\Room;
use App\Services\AnalitikService;
use Database\Seeders\AccountSeeder;
use Database\Seeders\ThresholdSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InsightDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const POLA_URL = 'http://127.0.0.1:8001/insights*';

    private AdminAccount $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(AccountSeeder::class);
        $this->seed(ThresholdSettingSeeder::class);

        Config::set('services.ai_service.url', 'http://127.0.0.1:8001');
        Config::set('services.ai_service.token', 'test-secret-token');
        Config::set('services.ai_service.timeout', 2);

        $this->admin = AdminAccount::firstOrFail();

        $room = Room::create([
            'nama_ruangan' => 'GU 702',
            'kapasitas' => 40,
            'lokasi' => 'Gedung Utama Lantai 7',
            'status' => 'tersedia',
        ]);

        DB::table('classification_results')->insert([
            'room_id' => $room->id,
            'schedule_id' => null,
            'tanggal' => '2026-10-06',
            'waktu_mulai' => '19:00:00',
            'waktu_selesai' => '20:00:00',
            'status' => 'dipakai_di_luar_jadwal',
            'menit_terjadwal' => 0,
            'menit_terpakai' => 60,
            'utilisasi_pct' => null,
            'rule_id' => 'R03',
            'penjelasan' => 'Terdeteksi pemakaian 60 menit di luar jadwal resmi.',
            'computed_at' => now(),
        ]);
    }

    public function test_dashboard_menampilkan_kalimat_insight_dari_layanan_ai(): void
    {
        Http::fake([self::POLA_URL => Http::response($this->isiInsight(), 200)]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kesimpulan Analisis')
            ->assertSee($this->isiInsight()['ringkasan_utama'])
            ->assertSee($this->isiInsight()['sorotan_utilisasi'])
            ->assertSee($this->isiInsight()['pola_sesi_kosong'])
            ->assertSee($this->isiInsight()['episode_luar_jadwal'])
            ->assertSee('data simulasi')
            ->assertSee('Panduan Cepat Smart Space')
            ->assertDontSee('Cara Membaca Hasil');

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'http://127.0.0.1:8001/insights'));
    }

    public function test_dashboard_tetap_tampil_dengan_pesan_cadangan_saat_layanan_mati(): void
    {
        Http::fake([
            self::POLA_URL => function () {
                throw new ConnectionException('Connection refused');
            },
        ]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kesimpulan Analisis')
            ->assertSee(AnalitikService::PESAN_INSIGHT_TIDAK_TERSEDIA)
            ->assertSee('GU 702')
            ->assertSee('Panduan Cepat Smart Space')
            ->assertDontSee('Cara Membaca Hasil');
    }

    public function test_dashboard_tetap_tampil_saat_layanan_membalas_galat_atau_bentuk_salah(): void
    {
        Http::fake([
            self::POLA_URL => Http::sequence()
                ->push(['detail' => 'galat'], 500)
                ->push(['foo' => 'bar'], 200),
        ]);

        foreach ([1, 2] as $ke) {
            $this->actingAs($this->admin, 'admin')
                ->get(route('admin.dashboard'))
                ->assertOk()
                ->assertSee(AnalitikService::PESAN_INSIGHT_TIDAK_TERSEDIA);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function isiInsight(): array
    {
        return [
            'tanggal_mulai' => '2026-09-07',
            'tanggal_selesai' => '2027-01-22',
            'ada_data' => true,
            'ringkasan_utama' => 'Pada periode 2026-09-07 s.d. 2027-01-22 tercatat 1 sesi: 0 sesi sesuai jadwal (0.0%), 0 sesi kosong meski terjadwal, dan 1 episode dipakai di luar jadwal.',
            'sorotan_utilisasi' => null,
            'pola_sesi_kosong' => 'Tidak ada sesi kosong meski terjadwal pada periode ini.',
            'episode_luar_jadwal' => 'Tercatat 1 episode dipakai di luar jadwal dengan total 1.0 jam; paling banyak pada GU 702 (1 episode).',
            'catatan_keterbatasan' => 'Seluruh angka berasal dari data simulasi. Pemakaian ruangan yang disetujui secara manual melalui Tata Usaha tidak tercatat sebagai jadwal resmi sehingga dapat muncul sebagai pemakaian di luar jadwal.',
        ];
    }
}
