<?php

namespace App\Services;

use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiServiceClient
{
    protected string $baseUrl;
    protected string $token;
    protected int $timeout;

    public const PESAN_LAYANAN_TIDAK_TERSEDIA = 'Layanan analitik sedang tidak tersedia, menampilkan data terakhir.';

    public function __construct(
        ?string $baseUrl = null,
        ?string $token = null,
        ?int $timeout = null
    ) {
        $this->baseUrl = rtrim($baseUrl ?? (string) Config::get('services.ai_service.url', 'http://127.0.0.1:8001'), '/');
        $this->token = $token ?? (string) Config::get('services.ai_service.token', '');
        $this->timeout = $timeout ?? (int) Config::get('services.ai_service.timeout', 30);
    }

    /**
     * Memanggil POST /classify ke layanan FastAPI AI Service.
     *
     * - Timeout default 30 detik.
     * - Tanpa retry otomatis untuk mencegah eksekusi ganda transaksi DELETE + INSERT.
     * - Header Authorization/X-Internal-Token untuk otentikasi internal.
     * - Menangkap kegagalan jaringan atau respons error dan mengembalikan status ramah.
     *
     * @param string $tanggalMulai Format YYYY-MM-DD
     * @param string $tanggalSelesai Format YYYY-MM-DD
     * @param int|null $roomId Batasi ke room_id tertentu bila diberikan
     * @return array{
     *     sukses: bool,
     *     pesan: string,
     *     data: array<string, mixed>|null,
     *     status_code: int|null
     * }
     */
    public function classify(string $tanggalMulai, string $tanggalSelesai, ?int $roomId = null): array
    {
        if (trim($this->token) === '' && app()->isProduction()) {
            Log::error('Konfigurasi AI_SERVICE_TOKEN kosong pada environment production.');

            return [
                'sukses' => false,
                'pesan' => self::PESAN_LAYANAN_TIDAK_TERSEDIA,
                'data' => null,
                'status_code' => null,
            ];
        }

        $url = "{$this->baseUrl}/classify";
        $payload = [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ];
        if ($roomId !== null) {
            $payload['room_id'] = $roomId;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'X-Internal-Token' => $this->token,
                    'Authorization' => "Bearer {$this->token}",
                    'Accept' => 'application/json',
                ])
                ->post($url, $payload);

            if ($response->successful()) {
                return [
                    'sukses' => true,
                    'pesan' => 'Klasifikasi berhasil dijalankan.',
                    'data' => $response->json(),
                    'status_code' => $response->status(),
                ];
            }

            $statusCode = $response->status();

            Log::warning('AI Service merespons dengan status gagal', [
                'url' => $url,
                'status' => $statusCode,
                'body' => $response->body(),
            ]);

            $pesan = match ($statusCode) {
                409 => 'Belum ada data okupansi pada rentang tanggal tersebut.',
                422 => 'Rentang tanggal atau parameter klasifikasi tidak valid.',
                401, 403 => 'Autentikasi ke layanan analitik gagal.',
                default => self::PESAN_LAYANAN_TIDAK_TERSEDIA,
            };

            return [
                'sukses' => false,
                'pesan' => $pesan,
                'data' => null,
                'status_code' => $statusCode,
            ];
        } catch (ConnectionException | RequestException $e) {
            Log::warning('Koneksi ke AI Service gagal atau timeout', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return [
                'sukses' => false,
                'pesan' => self::PESAN_LAYANAN_TIDAK_TERSEDIA,
                'data' => null,
                'status_code' => null,
            ];
        } catch (Exception $e) {
            Log::error('Kesalahan tak terduga saat menghubungi AI Service', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return [
                'sukses' => false,
                'pesan' => self::PESAN_LAYANAN_TIDAK_TERSEDIA,
                'data' => null,
                'status_code' => null,
            ];
        }
    }

    public const TIMEOUT_INSIGHT_DETIK = 5;

    /**
     * Memanggil GET /insights untuk kesimpulan analisis periode (SS3-05).
     *
     * Timeout dibatasi pendek supaya dashboard tidak menunggu lama bila layanan AI mati.
     * Tidak melempar galat: kegagalan dikembalikan sebagai sukses=false.
     *
     * @param string $tanggalMulai Format YYYY-MM-DD
     * @param string $tanggalSelesai Format YYYY-MM-DD
     * @return array{
     *     sukses: bool,
     *     pesan: string,
     *     data: array<string, mixed>|null,
     *     status_code: int|null
     * }
     */
    public function insights(string $tanggalMulai, string $tanggalSelesai): array
    {
        if (trim($this->token) === '' && app()->isProduction()) {
            Log::error('Konfigurasi AI_SERVICE_TOKEN kosong pada environment production.');

            return $this->hasilInsightGagal(null);
        }

        $url = "{$this->baseUrl}/insights";

        try {
            $response = Http::connectTimeout(1)
                ->timeout(min($this->timeout, self::TIMEOUT_INSIGHT_DETIK))
                ->withHeaders([
                    'X-Internal-Token' => $this->token,
                    'Authorization' => "Bearer {$this->token}",
                    'Accept' => 'application/json',
                ])
                ->get($url, [
                    'tanggal_mulai' => $tanggalMulai,
                    'tanggal_selesai' => $tanggalSelesai,
                ]);

            if ($response->successful()) {
                return [
                    'sukses' => true,
                    'pesan' => 'Insight berhasil dimuat.',
                    'data' => $response->json(),
                    'status_code' => $response->status(),
                ];
            }

            Log::warning('AI Service merespons /insights dengan status gagal', [
                'url' => $url,
                'status' => $response->status(),
            ]);

            return $this->hasilInsightGagal($response->status());
        } catch (Exception $e) {
            Log::warning('Gagal menghubungi AI Service untuk /insights', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return $this->hasilInsightGagal(null);
        }
    }

    /**
     * @return array{sukses: bool, pesan: string, data: null, status_code: int|null}
     */
    private function hasilInsightGagal(?int $statusCode): array
    {
        return [
            'sukses' => false,
            'pesan' => self::PESAN_LAYANAN_TIDAK_TERSEDIA,
            'data' => null,
            'status_code' => $statusCode,
        ];
    }
}
