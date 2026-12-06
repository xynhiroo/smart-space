<?php

namespace Tests\Feature;

use App\Services\AiServiceClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AiServiceClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.ai_service.url', 'http://127.0.0.1:8001');
        Config::set('services.ai_service.token', 'test-secret-token');
        Config::set('services.ai_service.timeout', 2);
    }

    public function test_classify_berhasil_mengembalikan_data(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/classify' => Http::response([
                'tanggal_mulai' => '2026-10-05',
                'tanggal_selesai' => '2026-10-09',
                'jumlah_ruang' => 17,
                'jumlah_baris' => 45,
                'per_status' => [
                    'sesuai_jadwal' => 30,
                    'kosong_meski_terjadwal' => 10,
                    'dipakai_di_luar_jadwal' => 5,
                ],
            ], 200),
        ]);

        $client = new AiServiceClient();
        $hasil = $client->classify('2026-10-05', '2026-10-09');

        $this->assertTrue($hasil['sukses']);
        $this->assertEquals(200, $hasil['status_code']);
        $this->assertEquals(45, $hasil['data']['jumlah_baris']);
        $this->assertEquals(17, $hasil['data']['jumlah_ruang']);

        Http::assertSent(function ($request) {
            return $request->url() === 'http://127.0.0.1:8001/classify'
                && $request->hasHeader('X-Internal-Token', 'test-secret-token')
                && $request->hasHeader('Authorization', 'Bearer test-secret-token')
                && $request['tanggal_mulai'] === '2026-10-05'
                && $request['tanggal_selesai'] === '2026-10-09';
        });
    }

    public function test_classify_menangani_http_409_belum_ada_data_okupansi(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/classify' => Http::response([
                'detail' => 'Belum ada data okupansi pada rentang tanggal itu.',
            ], 409),
        ]);

        $client = new AiServiceClient();
        $hasil = $client->classify('2026-10-05', '2026-10-09');

        $this->assertFalse($hasil['sukses']);
        $this->assertEquals(409, $hasil['status_code']);
        $this->assertStringContainsString('belum ada data okupansi', strtolower($hasil['pesan']));
        $this->assertNull($hasil['data']);
    }

    public function test_classify_menangani_http_422_rentang_tanggal_tidak_valid(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/classify' => Http::response([
                'detail' => 'tanggal_mulai tidak boleh setelah tanggal_selesai.',
            ], 422),
        ]);

        $client = new AiServiceClient();
        $hasil = $client->classify('2026-10-09', '2026-10-05');

        $this->assertFalse($hasil['sukses']);
        $this->assertEquals(422, $hasil['status_code']);
        $this->assertStringContainsString('tidak valid', strtolower($hasil['pesan']));
        $this->assertNull($hasil['data']);
    }

    public function test_classify_menangani_http_401_dan_403_autentikasi_gagal(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/classify' => Http::response([
                'detail' => 'Token internal tidak valid.',
            ], 403),
        ]);

        $client = new AiServiceClient();
        $hasil = $client->classify('2026-10-05', '2026-10-09');

        $this->assertFalse($hasil['sukses']);
        $this->assertEquals(403, $hasil['status_code']);
        $this->assertStringContainsString('autentikasi', strtolower($hasil['pesan']));
    }

    public function test_classify_gagal_atau_error_500_mengembalikan_pesan_ramah(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/classify' => Http::response([
                'detail' => 'Database connection failed',
            ], 500),
        ]);

        $client = new AiServiceClient();
        $hasil = $client->classify('2026-10-05', '2026-10-09');

        $this->assertFalse($hasil['sukses']);
        $this->assertEquals(500, $hasil['status_code']);
        $this->assertEquals(AiServiceClient::PESAN_LAYANAN_TIDAK_TERSEDIA, $hasil['pesan']);
        $this->assertNull($hasil['data']);
    }

    public function test_classify_saat_layanan_mati_atau_timeout_mengembalikan_pesan_ramah(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/classify' => function () {
                throw new ConnectionException('Connection refused');
            },
        ]);

        $client = new AiServiceClient();
        $hasil = $client->classify('2026-10-05', '2026-10-09');

        $this->assertFalse($hasil['sukses']);
        $this->assertNull($hasil['status_code']);
        $this->assertEquals(AiServiceClient::PESAN_LAYANAN_TIDAK_TERSEDIA, $hasil['pesan']);
        $this->assertNull($hasil['data']);
    }

    public function test_classify_token_kosong_di_production_mencatat_log_error_dan_tidak_crash(): void
    {
        Http::fake();
        Log::shouldReceive('error')->once();

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $client = new AiServiceClient('http://127.0.0.1:8001', '', 30);
            $hasil = $client->classify('2026-10-05', '2026-10-09');

            $this->assertFalse($hasil['sukses']);
            $this->assertNull($hasil['status_code']);
            $this->assertEquals(AiServiceClient::PESAN_LAYANAN_TIDAK_TERSEDIA, $hasil['pesan']);
            Http::assertNothingSent();
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_perintah_artisan_analitik_klasifikasi(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/classify' => Http::response([
                'tanggal_mulai' => '2026-10-05',
                'tanggal_selesai' => '2026-10-09',
                'jumlah_ruang' => 5,
                'jumlah_baris' => 10,
                'per_status' => [
                    'sesuai_jadwal' => 10,
                    'kosong_meski_terjadwal' => 0,
                    'dipakai_di_luar_jadwal' => 0,
                ],
            ], 200),
        ]);

        $exitCode = Artisan::call('analitik:klasifikasi', [
            'mulai' => '2026-10-05',
            'selesai' => '2026-10-09',
        ]);

        $this->assertEquals(0, $exitCode);
        $output = Artisan::output();
        $this->assertStringContainsString('Klasifikasi berhasil dijalankan.', $output);
    }
}
