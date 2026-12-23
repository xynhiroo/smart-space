<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PenruService
{
    private const TARGET_ROOMS = [
        'GU 604',
        'GU 701',
        'GU 702',
        'GU 704',
        'GU 705',
        'GU 706',
        'GU 707',
        'GU 805',
        'TA 10.3',
        'TA 11.5A',
    ];

    private const ROOM_ALIAS_MAP = [
        'GU.604' => 'GU 604',
        'GU 604' => 'GU 604',
        'GU.701' => 'GU 701',
        'GU 701' => 'GU 701',
        'GU.702' => 'GU 702',
        'GU 702' => 'GU 702',
        'GU.704' => 'GU 704',
        'GU 704' => 'GU 704',
        'GU.705' => 'GU 705',
        'GU 705' => 'GU 705',
        'GU.706' => 'GU 706',
        'GU 706' => 'GU 706',
        'GU.707' => 'GU 707',
        'GU 707' => 'GU 707',
        'GU.805' => 'GU 805',
        'GU 805' => 'GU 805',
        'TA.X.3' => 'TA 10.3',
        'TA X.3' => 'TA 10.3',
        'TA.10.3' => 'TA 10.3',
        'TA 10.3' => 'TA 10.3',
        'TA.XI.5B' => 'TA 11.5A',
        'TA XI.5B' => 'TA 11.5A',
        'TA.11.5B' => 'TA 11.5A',
        'TA 11.5B' => 'TA 11.5A',
        'TA.XI.5A' => 'TA 11.5A',
        'TA.11.5A' => 'TA 11.5A',
        'TA 11.5A' => 'TA 11.5A',
    ];

    /** @var array{sumber_data: string, records: array<int, array<string, string>>}|null */
    private ?array $cachedDataset = null;

    /**
     * Mencari transaksi peminjaman PENRU yang sah dan beririsan waktu dengan episode penggunaan ruangan.
     *
     * @return array{kode_peminjaman: string, keperluan: string, status_peminjaman: string, sumber_data: string}|null
     */
    public function cariPeminjamanSah(
        string $namaRuangan,
        string $tanggal,
        string $waktuMulai,
        string $waktuSelesai
    ): ?array {
        $targetRoom = $this->normalisasiKodeRuang($namaRuangan);
        if ($targetRoom === null) {
            return null;
        }

        $epMulai = $this->normalisasiWaktu($waktuMulai);
        $epSelesai = $this->normalisasiWaktu($waktuSelesai);
        if ($epMulai === null || $epSelesai === null) {
            return null;
        }

        $dataset = $this->muatDataset();
        $sumberData = $dataset['sumber_data'];

        foreach ($dataset['records'] as $loan) {
            if ($loan['room_code'] !== $targetRoom || $loan['tanggal'] !== $tanggal) {
                continue;
            }

            if ($epMulai < $loan['jam_selesai'] && $loan['jam_mulai'] < $epSelesai) {
                return [
                    'kode_peminjaman' => $loan['kode_peminjaman'],
                    'keperluan' => $loan['keperluan'],
                    'status_peminjaman' => $loan['status_peminjaman'],
                    'sumber_data' => $sumberData,
                ];
            }
        }

        return null;
    }

    /**
     * Memuat dataset peminjaman PENRU dari API (jika aktif) atau fallback ke berkas JSON lokal.
     *
     * @return array{sumber_data: string, records: array<int, array<string, string>>}
     */
    private function muatDataset(): array
    {
        if ($this->cachedDataset !== null) {
            return $this->cachedDataset;
        }

        $mode = strtolower((string) config('services.penru.mode', 'hybrid'));
        $token = trim((string) config('services.penru.api_token', ''));

        if (in_array($mode, ['hybrid', 'api'], true) && $token !== '') {
            $apiRecords = $this->ambilDariApi($token);
            if ($apiRecords !== null) {
                return $this->cachedDataset = [
                    'sumber_data' => 'api',
                    'records' => $apiRecords,
                ];
            }
        }

        return $this->cachedDataset = [
            'sumber_data' => 'file',
            'records' => $this->muatDariBerkasLokal(),
        ];
    }

    /**
     * Mengambil dan menyanitasi daftar peminjaman dari endpoint GET /loans PENRU.
     *
     * @return array<int, array<string, string>>|null
     */
    private function ambilDariApi(string $token): ?array
    {
        $baseUrl = rtrim((string) config('services.penru.api_url', ''), '/');
        if ($baseUrl === '') {
            return null;
        }

        $timeout = min(5, max(1, (int) config('services.penru.timeout', 5)));
        $sandboxHeader = trim((string) config('services.penru.dummy_sandbox', ''));

        $headers = ['Accept' => 'application/json'];
        if ($sandboxHeader !== '') {
            $headers['X-Dummy-Sandbox'] = $sandboxHeader;
        }

        try {
            $response = Http::withToken($token)
                ->withHeaders($headers)
                ->timeout($timeout)
                ->get($baseUrl . '/loans');

            if (! $response->successful()) {
                Log::warning('PENRU API mengembalikan status non-sukses, beralih ke fallback lokal.', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            $payload = $response->json();
            if (! is_array($payload)) {
                return null;
            }

            $rows = isset($payload['data']) && is_array($payload['data'])
                ? $payload['data']
                : $payload;

            return $this->sanitasiDanNormalkan($rows);
        } catch (Throwable $e) {
            Log::warning('Gagal terhubung ke PENRU API, beralih ke fallback lokal.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Memuat daftar peminjaman bersih dari storage/app/penru/penru_clean.json.
     *
     * @return array<int, array<string, string>>
     */
    private function muatDariBerkasLokal(): array
    {
        $path = (string) config('services.penru.fallback_file', storage_path('app/penru/penru_clean.json'));
        if ($path === '' || ! is_file($path)) {
            return [];
        }

        $content = file_get_contents($path);
        if ($content === false) {
            return [];
        }

        $decoded = json_decode($content, true);
        if (! is_array($decoded)) {
            return [];
        }

        return $this->sanitasiDanNormalkan($decoded);
    }

    /**
     * Membuang seluruh field PII dan menormalkan kode ruangan, waktu, serta status peminjaman.
     *
     * @param array<int|string, mixed> $rows
     * @return array<int, array<string, string>>
     */
    private function sanitasiDanNormalkan(array $rows): array
    {
        $clean = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rawStatus = $row['status_peminjaman']
                ?? $row['status_label']
                ?? (is_string($row['status'] ?? null) ? $row['status'] : '');
            $status = trim((string) $rawStatus);
            if (! $this->isStatusSah($status)) {
                continue;
            }

            $nestedRoomCode = is_array($row['room'] ?? null) ? (string) ($row['room']['code'] ?? '') : '';
            $rawRoom = (string) ($row['room_code'] ?? $row['kode_ruangan'] ?? $row['nama_ruangan'] ?? $nestedRoomCode);
            $roomCode = $this->normalisasiKodeRuang($rawRoom);
            if ($roomCode === null) {
                continue;
            }

            $tanggal = trim((string) ($row['tanggal'] ?? $row['date'] ?? $row['loan_date'] ?? ''));
            $jamMulai = $this->normalisasiWaktu((string) ($row['jam_mulai'] ?? $row['waktu_mulai'] ?? $row['start_time'] ?? ''));
            $jamSelesai = $this->normalisasiWaktu((string) ($row['jam_selesai'] ?? $row['waktu_selesai'] ?? $row['end_time'] ?? ''));
            $kode = trim((string) ($row['kode_peminjaman'] ?? $row['id_peminjaman'] ?? $row['id'] ?? ''));
            $keperluan = trim((string) ($row['keperluan'] ?? $row['keperluan_peminjaman'] ?? $row['activity_name'] ?? 'Peminjaman Ruangan'));

            if ($tanggal === '' || $jamMulai === null || $jamSelesai === null || $kode === '') {
                continue;
            }

            $clean[] = [
                'kode_peminjaman' => $kode,
                'tanggal' => $tanggal,
                'room_code' => $roomCode,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'status_peminjaman' => $status,
                'keperluan' => $keperluan !== '' ? $keperluan : 'Peminjaman Ruangan',
            ];
        }

        return $clean;
    }

    private function isStatusSah(string $status): bool
    {
        $lower = mb_strtolower(trim($status));
        if ($lower === '') {
            return false;
        }
        if (str_contains($lower, 'expired') || str_contains($lower, 'menunggu') || str_contains($lower, 'tolak') || str_contains($lower, 'batal')) {
            return false;
        }

        return $lower === 'selesai' || str_contains($lower, 'disetujui');
    }

    public function normalisasiKodeRuang(string $rawRoom): ?string
    {
        $cleaned = strtoupper(preg_replace('/\s+/', ' ', trim($rawRoom)) ?? '');
        if ($cleaned === '') {
            return null;
        }

        $mapped = self::ROOM_ALIAS_MAP[$cleaned] ?? null;
        if ($mapped !== null && in_array($mapped, self::TARGET_ROOMS, true)) {
            return $mapped;
        }

        return null;
    }

    private function normalisasiWaktu(string $rawTime): ?string
    {
        $cleaned = str_replace('.', ':', trim($rawTime));
        if (! preg_match('/^(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?$/', $cleaned, $m)) {
            return null;
        }

        return sprintf('%02d:%02d:%02d', (int) $m[1], (int) $m[2], (int) ($m[3] ?? 0));
    }
}
