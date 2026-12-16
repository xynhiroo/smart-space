<?php

namespace Tests\Feature;

use App\Services\AiServiceClient;
use App\Services\AnalitikService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class InsightAiServiceTest extends TestCase
{
    private const POLA_URL = 'http://127.0.0.1:8001/insights*';

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.ai_service.url', 'http://127.0.0.1:8001');
        Config::set('services.ai_service.token', 'test-secret-token');
        Config::set('services.ai_service.timeout', 30);
    }

    public function test_klien_mengirim_get_dengan_token_dan_periode_lalu_mengembalikan_data(): void
    {
        Http::fake([self::POLA_URL => Http::response($this->isiInsight(), 200)]);

        $hasil = (new AiServiceClient())->insights('2026-10-05', '2026-10-09');

        $this->assertTrue($hasil['sukses']);
        $this->assertSame(200, $hasil['status_code']);
        $this->assertSame($this->isiInsight()['ringkasan_utama'], $hasil['data']['ringkasan_utama']);

        Http::assertSent(function ($request) {
            return $request->method() === 'GET'
                && str_starts_with($request->url(), 'http://127.0.0.1:8001/insights')
                && str_contains($request->url(), 'tanggal_mulai=2026-10-05')
                && str_contains($request->url(), 'tanggal_selesai=2026-10-09')
                && $request->hasHeader('X-Internal-Token', 'test-secret-token')
                && $request->hasHeader('Authorization', 'Bearer test-secret-token');
        });
    }

    public function test_klien_mengembalikan_pesan_ramah_untuk_status_gagal(): void
    {
        $kodeGagal = [401, 403, 422, 500];
        $urutan = Http::sequence();
        foreach ($kodeGagal as $kode) {
            $urutan->push(['detail' => 'galat'], $kode);
        }
        // Http::fake yang dipanggil berulang tidak menimpa stub lama, jadi semua balasan didaftarkan sekali.
        Http::fake([self::POLA_URL => $urutan]);
        $klien = new AiServiceClient();

        foreach ($kodeGagal as $kode) {
            $hasil = $klien->insights('2026-10-05', '2026-10-09');

            $this->assertFalse($hasil['sukses']);
            $this->assertSame($kode, $hasil['status_code']);
            $this->assertSame(AiServiceClient::PESAN_LAYANAN_TIDAK_TERSEDIA, $hasil['pesan']);
            $this->assertNull($hasil['data']);
        }
    }

    public function test_klien_saat_layanan_mati_atau_timeout_tidak_melempar_galat(): void
    {
        Http::fake([
            self::POLA_URL => function () {
                throw new ConnectionException('Connection refused');
            },
        ]);

        $hasil = (new AiServiceClient())->insights('2026-10-05', '2026-10-09');

        $this->assertFalse($hasil['sukses']);
        $this->assertNull($hasil['status_code']);
        $this->assertSame(AiServiceClient::PESAN_LAYANAN_TIDAK_TERSEDIA, $hasil['pesan']);
        $this->assertNull($hasil['data']);
    }

    public function test_klien_token_kosong_di_production_tidak_mengirim_permintaan(): void
    {
        Http::fake();
        Log::shouldReceive('error')->once();

        $envAsli = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $hasil = (new AiServiceClient('http://127.0.0.1:8001', '', 30))->insights('2026-10-05', '2026-10-09');

            $this->assertFalse($hasil['sukses']);
            Http::assertNothingSent();
        } finally {
            $this->app['env'] = $envAsli;
        }
    }

    public function test_service_memakai_kalimat_dari_layanan_ai(): void
    {
        Http::fake([self::POLA_URL => Http::response($this->isiInsight(), 200)]);

        $insight = (new AnalitikService())->ambilInsight('2026-10-05', '2026-10-09');

        $this->assertTrue($insight['tersedia']);
        $this->assertSame($this->isiInsight()['ringkasan_utama'], $insight['ringkasan_utama']);
        $this->assertSame($this->isiInsight()['sorotan_utilisasi'], $insight['sorotan_utilisasi']);
        $this->assertSame($this->isiInsight()['pola_sesi_kosong'], $insight['pola_sesi_kosong']);
        $this->assertSame($this->isiInsight()['episode_luar_jadwal'], $insight['episode_luar_jadwal']);
        $this->assertSame($this->isiInsight()['catatan_keterbatasan'], $insight['catatan_keterbatasan']);
    }

    public function test_service_memakai_pesan_cadangan_bila_layanan_mati(): void
    {
        Http::fake([
            self::POLA_URL => function () {
                throw new ConnectionException('Connection refused');
            },
        ]);

        $insight = (new AnalitikService())->ambilInsight('2026-10-05', '2026-10-09');

        $this->assertFalse($insight['tersedia']);
        $this->assertSame(AnalitikService::PESAN_INSIGHT_TIDAK_TERSEDIA, $insight['ringkasan_utama']);
        $this->assertNull($insight['sorotan_utilisasi']);
        $this->assertNull($insight['pola_sesi_kosong']);
        $this->assertNull($insight['episode_luar_jadwal']);
        $this->assertNotSame('', $insight['catatan_keterbatasan']);
    }

    public function test_service_memakai_pesan_cadangan_bila_bentuk_respons_salah(): void
    {
        Http::fake([
            self::POLA_URL => Http::sequence()
                ->push(['foo' => 'bar'], 200)
                ->push(['ringkasan_utama' => 123, 'catatan_keterbatasan' => 'x'], 200),
        ]);
        $service = new AnalitikService();

        foreach ([1, 2] as $ke) {
            $insight = $service->ambilInsight('2026-10-05', '2026-10-09');

            $this->assertFalse($insight['tersedia'], "Panggilan ke-{$ke}");
            $this->assertSame(AnalitikService::PESAN_INSIGHT_TIDAK_TERSEDIA, $insight['ringkasan_utama']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function isiInsight(): array
    {
        return [
            'tanggal_mulai' => '2026-10-05',
            'tanggal_selesai' => '2026-10-09',
            'ada_data' => true,
            'ringkasan_utama' => 'Pada periode 2026-10-05 s.d. 2026-10-09 tercatat 3 sesi: 1 sesi sesuai jadwal (33.3%), 1 sesi kosong meski terjadwal, dan 1 episode dipakai di luar jadwal.',
            'sorotan_utilisasi' => 'Ruang GU 702 dijadwalkan 2.0 jam dan terpakai 1.8 jam (utilisasi 91.7%).',
            'pola_sesi_kosong' => 'Terdapat 1 sesi kosong meski terjadwal; paling sering pada hari Selasa (1 sesi) dan paling banyak pada GU 702 (1 sesi).',
            'episode_luar_jadwal' => 'Tercatat 1 episode dipakai di luar jadwal dengan total 1.0 jam; paling banyak pada Lab Jaringan (1 episode).',
            'catatan_keterbatasan' => 'Seluruh angka berasal dari data simulasi. Pemakaian ruangan yang disetujui secara manual melalui Tata Usaha tidak tercatat sebagai jadwal resmi sehingga dapat muncul sebagai pemakaian di luar jadwal.',
        ];
    }
}
