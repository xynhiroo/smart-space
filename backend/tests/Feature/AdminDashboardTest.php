<?php

namespace Tests\Feature;

use App\Models\AdminAccount;
use App\Models\MahasiswaAccount;
use App\Models\Room;
use App\Models\Schedule;
use App\Services\AiServiceClient;
use Carbon\Carbon;
use Database\Seeders\AccountSeeder;
use Database\Seeders\ThresholdSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private AdminAccount $admin;
    private Room $roomA;
    private Room $roomB;
    private Schedule $scheduleA;
    private Schedule $scheduleB;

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

        $this->roomA = Room::create([
            'nama_ruangan' => 'GU 702',
            'kapasitas' => 40,
            'lokasi' => 'Gedung Utama Lantai 7',
            'status' => 'tersedia',
        ]);

        $this->roomB = Room::create([
            'nama_ruangan' => 'Lab Jaringan',
            'kapasitas' => 30,
            'lokasi' => 'Gedung RTF Lantai 2',
            'status' => 'tersedia',
        ]);

        $this->scheduleA = Schedule::create([
            'room_id' => $this->roomA->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'mata_kuliah' => 'Interaksi Manusia Komputer',
            'dosen' => 'Dosen IMK',
        ]);

        $this->scheduleB = Schedule::create([
            'room_id' => $this->roomB->id,
            'hari' => 'Senin',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'mata_kuliah' => 'Jaringan Komputer',
            'dosen' => 'Dosen Jarkom',
        ]);
    }

    public function test_dashboard_and_reclassify_require_admin_guard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.dashboard.klasifikasi-ulang'))
            ->assertRedirect(route('admin.login'));

        $mahasiswa = MahasiswaAccount::firstOrFail();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->post(route('admin.dashboard.klasifikasi-ulang'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_dashboard_renders_summary_matrix_utilization_and_out_of_schedule_panel(): void
    {
        $this->insertClassificationRow([
            'room_id' => $this->roomA->id,
            'schedule_id' => $this->scheduleA->id,
            'tanggal' => '2026-10-05',
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'status' => 'sesuai_jadwal',
            'menit_terjadwal' => 120,
            'menit_terpakai' => 110,
            'utilisasi_pct' => 91.67,
            'rule_id' => 'R1',
            'penjelasan' => 'Ruangan terjadwal dan terpakai 110 menit dari 120 menit.',
        ]);

        $this->insertClassificationRow([
            'room_id' => $this->roomB->id,
            'schedule_id' => $this->scheduleB->id,
            'tanggal' => '2026-10-05',
            'waktu_mulai' => '10:00:00',
            'waktu_selesai' => '12:00:00',
            'status' => 'kosong_meski_terjadwal',
            'menit_terjadwal' => 120,
            'menit_terpakai' => 10,
            'utilisasi_pct' => 8.33,
            'rule_id' => 'R2',
            'penjelasan' => 'Ruangan terjadwal tetapi hanya terisi 10 menit.',
        ]);

        $this->insertClassificationRow([
            'room_id' => $this->roomB->id,
            'schedule_id' => null,
            'tanggal' => '2026-10-06',
            'waktu_mulai' => '19:00:00',
            'waktu_selesai' => '20:00:00',
            'status' => 'dipakai_di_luar_jadwal',
            'menit_terjadwal' => 0,
            'menit_terpakai' => 60,
            'utilisasi_pct' => null,
            'rule_id' => 'R3',
            'penjelasan' => 'Terdeteksi pemakaian 60 menit di luar jadwal resmi.',
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk();

        // Label wajib & tanpa prediksi risiko ML / tanpa tombol Kelola Ruangan di header dashboard
        $response->assertSee('Dashboard analitik')
            ->assertSee('Data simulasi')
            ->assertSee('Total Sesi')
            ->assertSee('Sesuai jadwal')
            ->assertSee('Kosong meski terjadwal')
            ->assertSee('Dipakai di luar jadwal')
            ->assertSee('Rata-rata utilisasi')
            ->assertSee('Angka status menunjukkan jumlah kejadian, bukan jumlah ruangan.')
            ->assertSee('Jalur waktu')
            ->assertSee('Utilisasi per Ruangan')
            ->assertSee('Perlu ditinjau')
            ->assertSee('Kesimpulan Analisis')
            ->assertSee('Panduan Cepat Smart Space')
            ->assertSee('Mengerti, mulai gunakan')
            ->assertSee('smart_space_admin_guide_seen_v1', false)
            ->assertDontSee('Cara Membaca Hasil')
            ->assertSee('GU 702')
            ->assertSee('Lab Jaringan')
            ->assertSee('Tinggi')
            ->assertSee('Rendah')
            ->assertSee('Rule R3')
            ->assertSee('60 menit')
            ->assertSee('Terdeteksi pemakaian 60 menit di luar jadwal resmi.')
            ->assertSee('1 episode');

        $this->assertStringNotContainsString('Prediksi Risiko', $response->getContent());
        $this->assertStringNotContainsString('risiko ML', $response->getContent());
        $this->assertStringNotContainsString('text-gold', $response->getContent());
        $this->assertStringNotContainsString('text-[#E0C58F]', $response->getContent());
    }

    public function test_dashboard_renders_clean_state_when_no_out_of_schedule_episodes(): void
    {
        $this->insertClassificationRow([
            'room_id' => $this->roomA->id,
            'schedule_id' => $this->scheduleA->id,
            'tanggal' => '2026-10-05',
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'status' => 'sesuai_jadwal',
            'menit_terjadwal' => 120,
            'menit_terpakai' => 100,
            'utilisasi_pct' => 83.33,
            'rule_id' => 'R1',
            'penjelasan' => 'Sesi berjalan sesuai jadwal.',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada pemakaian di luar jadwal')
            ->assertSee('0 episode');
    }

    public function test_dashboard_period_filters_and_custom_date_validation(): void
    {
        $today = Carbon::today()->toDateString();
        $fiveDaysAgo = Carbon::today()->subDays(5)->toDateString();
        $twentyDaysAgo = Carbon::today()->subDays(20)->toDateString();

        $this->insertClassificationRow([
            'room_id' => $this->roomA->id,
            'schedule_id' => $this->scheduleA->id,
            'tanggal' => $today,
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '09:00:00',
            'status' => 'sesuai_jadwal',
            'menit_terjadwal' => 60,
            'menit_terpakai' => 60,
            'utilisasi_pct' => 100.0,
            'rule_id' => 'R1',
            'penjelasan' => 'Sesi hari ini.',
        ]);

        $this->insertClassificationRow([
            'room_id' => $this->roomA->id,
            'schedule_id' => $this->scheduleA->id,
            'tanggal' => $fiveDaysAgo,
            'waktu_mulai' => '10:00:00',
            'waktu_selesai' => '11:00:00',
            'status' => 'kosong_meski_terjadwal',
            'menit_terjadwal' => 60,
            'menit_terpakai' => 0,
            'utilisasi_pct' => 0.0,
            'rule_id' => 'R2',
            'penjelasan' => 'Sesi 5 hari lalu.',
        ]);

        $this->insertClassificationRow([
            'room_id' => $this->roomB->id,
            'schedule_id' => null,
            'tanggal' => $twentyDaysAgo,
            'waktu_mulai' => '19:00:00',
            'waktu_selesai' => '20:00:00',
            'status' => 'dipakai_di_luar_jadwal',
            'menit_terjadwal' => 0,
            'menit_terpakai' => 60,
            'utilisasi_pct' => null,
            'rule_id' => 'R3',
            'penjelasan' => 'Luar jadwal 20 hari lalu.',
        ]);

        // Filter hari_ini -> hanya 1 sesi sesuai jadwal, 0 luar jadwal
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard', ['periode' => 'hari_ini']))
            ->assertOk()
            ->assertSee('Tidak ada pemakaian di luar jadwal')
            ->assertSee('100,0%')
            ->assertSee('Berjalan memenuhi ambang');

        // Filter 7_hari -> 2 sesi (hari ini + 5 hari lalu), tanpa episode 20 hari lalu
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard', ['periode' => '7_hari']))
            ->assertOk()
            ->assertSee('50,0%')
            ->assertDontSee('Luar jadwal 20 hari lalu.');

        // Filter kustom -> mencakup 20 hari lalu saja
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard', [
                'periode' => 'kustom',
                'tanggal_mulai' => $twentyDaysAgo,
                'tanggal_selesai' => $twentyDaysAgo,
            ]))
            ->assertOk()
            ->assertSee('Luar jadwal 20 hari lalu.');

        // Validasi tanggal kustom terbalik
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard', [
                'periode' => 'kustom',
                'tanggal_mulai' => '2026-10-20',
                'tanggal_selesai' => '2026-10-10',
            ]));

        $response->assertRedirect(route('admin.dashboard', ['periode' => 'semester']));
        $response->assertSessionHasErrors('tanggal_selesai');
        $errors = session('errors')->get('tanggal_selesai');
        $this->assertStringContainsString('tidak boleh lebih awal', $errors[0]);
    }

    public function test_dashboard_renders_empty_state_when_no_data_in_period(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard', ['periode' => 'semester']))
            ->assertOk()
            ->assertSee('Belum ada data pada periode ini')
            ->assertSee('Lihat Semester Berjalan');
    }

    public function test_reclassify_handles_success_and_ai_service_failure_gracefully(): void
    {
        $this->insertClassificationRow([
            'room_id' => $this->roomA->id,
            'schedule_id' => $this->scheduleA->id,
            'tanggal' => '2026-10-05',
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'status' => 'sesuai_jadwal',
            'menit_terjadwal' => 120,
            'menit_terpakai' => 100,
            'utilisasi_pct' => 83.33,
            'rule_id' => 'R1',
            'penjelasan' => 'Data klasifikasi terakhir.',
        ]);

        // 1. Skenario sukses (mengikuti skema respons nyata FastAPI)
        Http::fake([
            'http://127.0.0.1:8001/classify' => Http::response([
                'tanggal_mulai' => '2026-09-07',
                'tanggal_selesai' => '2027-01-22',
                'jumlah_ruang' => 2,
                'jumlah_baris' => 32,
                'per_status' => [
                    'sesuai_jadwal' => 28,
                    'kosong_meski_terjadwal' => 2,
                    'dipakai_di_luar_jadwal' => 2,
                ],
            ], 200),
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.dashboard.klasifikasi-ulang'), [
                'periode' => 'semester',
            ])
            ->assertRedirect(route('admin.dashboard', ['periode' => 'semester']))
            ->assertSessionHas('status', fn (string $msg): bool => str_contains($msg, '32 hasil diproses'));

        // 2. Skenario AI Service mati / timeout (tanpa error 500, data lama tetap tampil)
        Http::fake([
            'http://127.0.0.1:8001/classify' => function (): void {
                throw new ConnectionException('Connection refused');
            },
        ]);

        $redirectResponse = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.dashboard.klasifikasi-ulang'), [
                'periode' => 'semester',
            ]);

        $redirectResponse->assertRedirect(route('admin.dashboard', ['periode' => 'semester']))
            ->assertSessionHas('ai_warning', AiServiceClient::PESAN_LAYANAN_TIDAK_TERSEDIA);

        $this->followRedirects($redirectResponse)
            ->assertOk()
            ->assertSee('Layanan Analitik Tidak Tersedia')
            ->assertSee(AiServiceClient::PESAN_LAYANAN_TIDAK_TERSEDIA)
            ->assertSee('GU 702')
            ->assertSee('Berjalan memenuhi ambang');
    }

    public function test_dashboard_reflects_updated_threshold_settings_in_guidance_text(): void
    {
        DB::table('threshold_settings')->where('key', 'empty_min_occupied_minutes')->update(['value' => '30']);
        DB::table('threshold_settings')->where('key', 'outside_schedule_min_minutes')->update(['value' => '50']);
        DB::table('threshold_settings')->where('key', 'utilization_low_max')->update(['value' => '35']);
        DB::table('threshold_settings')->where('key', 'utilization_medium_max')->update(['value' => '75']);

        $this->insertClassificationRow([
            'room_id' => $this->roomA->id,
            'schedule_id' => $this->scheduleA->id,
            'tanggal' => '2026-10-05',
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'status' => 'sesuai_jadwal',
            'menit_terjadwal' => 120,
            'menit_terpakai' => 100,
            'utilisasi_pct' => 83.33,
            'rule_id' => 'R1',
            'penjelasan' => 'Sesi berjalan sesuai jadwal.',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('30 menit')
            ->assertSee('50 menit')
            ->assertSee('Rendah 0–35%')
            ->assertSee('Sedang 36–75%')
            ->assertSee('Tinggi 76–100%')
            ->assertSee('Rendah (0–35%)')
            ->assertSee('Sedang (36–75%)')
            ->assertSee('Tinggi (76–100%)');
    }

    public function test_dashboard_displays_last_updated_timestamp_and_matrix_room_highlight(): void
    {
        $this->insertClassificationRow([
            'room_id' => $this->roomB->id,
            'schedule_id' => null,
            'tanggal' => '2026-10-06',
            'waktu_mulai' => '19:00:00',
            'waktu_selesai' => '20:00:00',
            'status' => 'dipakai_di_luar_jadwal',
            'menit_terjadwal' => 0,
            'menit_terpakai' => 60,
            'utilisasi_pct' => null,
            'rule_id' => 'R3',
            'penjelasan' => 'Terdeteksi pemakaian 60 menit di luar jadwal resmi.',
            'computed_at' => Carbon::create(2026, 10, 6, 20, 15, 0, 'Asia/Jakarta'),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard', [
                'sorot_ruang' => $this->roomB->id,
                'tanggal_matriks' => '2026-10-06',
                'sorot_mulai' => '19:00',
                'sorot_selesai' => '20:00',
            ]))
            ->assertOk();

        $response->assertSee('Diperbarui')
            ->assertSee('WIB')
            ->assertSee('Lihat di Matriks')
            ->assertSee('adminDashboard(', false)
            ->assertSee('highlightedRoomId\u0022:' . $this->roomB->id, false)
            ->assertSee("scrollToMatriks({$this->roomB->id}, '2026-10-06', '19:00', '20:00')", false)
            ->assertSee('Panduan Cepat Smart Space');

        // Pastikan tidak ada kebocoran JS mentah di luar tag <script>
        $htmlWithoutScripts = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $response->getContent()) ?? '';
        $this->assertStringNotContainsString('highlightFadeTimer', $htmlWithoutScripts);
        $this->assertStringNotContainsString('this.matrixScrollHint = false', $htmlWithoutScripts);
        $this->assertStringNotContainsString('targetLeft > 8', $htmlWithoutScripts);
    }

    public function test_dashboard_ajax_partial_period_reload_returns_analytics_partial_without_layout(): void
    {
        $this->insertClassificationRow([
            'room_id' => $this->roomA->id,
            'schedule_id' => $this->scheduleA->id,
            'tanggal' => now('Asia/Jakarta')->toDateString(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard', ['periode' => 'hari_ini']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk();

        $response->assertSee('data-periode="hari_ini"', false)
            ->assertSee('data-utilization-chart', false)
            ->assertSee('data-utilization-chart-canvas', false)
            ->assertDontSee('<aside', false);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard', [
                'periode' => 'kustom',
                'tanggal_mulai' => '2026-10-10',
                'tanggal_selesai' => '2026-10-05',
            ]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_dashboard_utilization_chart_payload_matches_data_and_handles_unscheduled_rooms(): void
    {
        $roomUnscheduled = Room::create([
            'nama_ruangan' => 'TA 99.1',
            'kapasitas' => 25,
            'lokasi' => 'Gedung TA Lantai 9',
            'status' => 'tersedia',
        ]);

        DB::table('threshold_settings')->where('key', 'utilization_low_max')->update(['value' => '35']);
        DB::table('threshold_settings')->where('key', 'utilization_medium_max')->update(['value' => '75']);

        $this->insertClassificationRow([
            'room_id' => $this->roomA->id,
            'schedule_id' => $this->scheduleA->id,
            'tanggal' => '2026-10-05',
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'status' => 'sesuai_jadwal',
            'menit_terjadwal' => 120,
            'menit_terpakai' => 108,
            'utilisasi_pct' => 90.0,
            'rule_id' => 'R1',
            'penjelasan' => 'Sesi tinggi.',
        ]);

        $this->insertClassificationRow([
            'room_id' => $this->roomB->id,
            'schedule_id' => $this->scheduleB->id,
            'tanggal' => '2026-10-05',
            'waktu_mulai' => '10:00:00',
            'waktu_selesai' => '12:00:00',
            'status' => 'kosong_meski_terjadwal',
            'menit_terjadwal' => 120,
            'menit_terpakai' => 24,
            'utilisasi_pct' => 20.0,
            'rule_id' => 'R2',
            'penjelasan' => 'Sesi rendah.',
        ]);

        // Ruangan tanpa jadwal (hanya episode luar jadwal, menit_terjadwal = 0)
        $this->insertClassificationRow([
            'room_id' => $roomUnscheduled->id,
            'schedule_id' => null,
            'tanggal' => '2026-10-06',
            'waktu_mulai' => '19:00:00',
            'waktu_selesai' => '20:00:00',
            'status' => 'dipakai_di_luar_jadwal',
            'menit_terjadwal' => 0,
            'menit_terpakai' => 60,
            'utilisasi_pct' => null,
            'rule_id' => 'R3',
            'penjelasan' => 'Pemakaian tanpa jadwal resmi.',
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk();

        $content = $response->getContent();
        $response->assertSee('Peringkat Utilisasi Ruangan')
            ->assertSee('Tertinggi: GU 702 (90,0%)')
            ->assertSee('Terendah: Lab Jaringan (20,0%)')
            ->assertSee('role="img"', false)
            ->assertSee('Rendah</strong> 0-35%', false)
            ->assertSee('Sedang</strong> 36-75%', false)
            ->assertSee('Tinggi</strong> 76-100%', false);

        $this->assertMatchesRegularExpression(
            '/<script type="application\/json" data-utilization-chart>\s*(.*?)\s*<\/script>/s',
            $content
        );
        preg_match(
            '/<script type="application\/json" data-utilization-chart>\s*(.*?)\s*<\/script>/s',
            $content,
            $matches
        );

        $payload = json_decode($matches[1] ?? '', true);
        $this->assertIsArray($payload);
        $this->assertSame(35, $payload['ambang']['low_max']);
        $this->assertSame(75, $payload['ambang']['medium_max']);
        $this->assertSame('GU 702', $payload['tertinggi']['nama_ruangan']);
        $this->assertSame('Lab Jaringan', $payload['terendah']['nama_ruangan']);
        $this->assertFalse($payload['semua_identik']);

        // Urutan: tertinggi -> terendah -> tanpa jadwal paling bawah
        $names = array_column($payload['items'], 'nama_ruangan');
        $this->assertSame(['GU 702', 'Lab Jaringan', 'TA 99.1'], $names);
        $this->assertSame('#112250', $payload['items'][0]['warna']);
        $this->assertSame('#B45309', $payload['items'][1]['warna']);
        $this->assertFalse($payload['items'][2]['terjadwal']);
        $this->assertSame('Tidak ada jadwal', $payload['items'][2]['posisi_label']);
        $this->assertNull($payload['items'][2]['utilisasi_pct']);

        $this->assertStringNotContainsString('text-gold', $content);
        $this->assertStringNotContainsString('text-[#E0C58F]', $content);
    }

    public function test_dashboard_utilization_chart_handles_only_unscheduled_episodes_without_error(): void
    {
        $this->insertClassificationRow([
            'room_id' => $this->roomA->id,
            'schedule_id' => null,
            'tanggal' => '2026-10-06',
            'waktu_mulai' => '19:00:00',
            'waktu_selesai' => '20:00:00',
            'status' => 'dipakai_di_luar_jadwal',
            'menit_terjadwal' => 0,
            'menit_terpakai' => 60,
            'utilisasi_pct' => null,
            'rule_id' => 'R3',
            'penjelasan' => 'Pemakaian tanpa jadwal.',
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Peringkat Utilisasi Ruangan')
            ->assertSee('data-utilization-chart', false)
            ->assertDontSee('Tertinggi:')
            ->assertDontSee('Terendah:');

        preg_match(
            '/<script type="application\/json" data-utilization-chart>\s*(.*?)\s*<\/script>/s',
            $response->getContent(),
            $matches
        );
        $payload = json_decode($matches[1] ?? '', true);
        $this->assertIsArray($payload);
        $this->assertNull($payload['tertinggi']);
        $this->assertNull($payload['terendah']);
    }

    /**
     * Helper untuk menyisipkan baris uji pada tabel read-only classification_results.
     *
     * @param array<string, mixed> $overrides
     */
    private function insertClassificationRow(array $overrides): void
    {
        DB::table('classification_results')->insert(array_merge([
            'room_id' => $this->roomA->id,
            'schedule_id' => $this->scheduleA->id,
            'tanggal' => '2026-10-05',
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'status' => 'sesuai_jadwal',
            'menit_terjadwal' => 120,
            'menit_terpakai' => 100,
            'utilisasi_pct' => 83.33,
            'rule_id' => 'R1',
            'penjelasan' => 'Baris uji',
            'computed_at' => now(),
        ], $overrides));
    }
}
