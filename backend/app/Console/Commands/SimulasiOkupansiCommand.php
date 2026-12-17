<?php

namespace App\Console\Commands;

use App\Services\AiServiceClient;
use App\Services\AnalitikService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class SimulasiOkupansiCommand extends Command
{
    protected $signature = 'smartspace:simulasi-okupansi
                            {--tanggal= : Tanggal target WIB (YYYY-MM-DD)}
                            {--slot= : Slot 10 menit WIB (HH:MM)}
                            {--seed=3003 : Seed deterministik}
                            {--jumlah-slot=1 : Jumlah slot berurutan untuk mode streaming}
                            {--jeda-detik=0 : Jeda antar-slot dalam detik}
                            {--database= : Nama database target opsional}
                            {--allow-any-database : Izinkan menulis ke database di luar daftar pengaman}
                            {--ukur-dashboard : Ukur total waktu hingga data dashboard selesai disiapkan}';

    protected $description = 'Menjalankan simulasi okupansi berjalan via ai-service untuk pembuktian NFR-01';

    public function handle(AnalitikService $analitikService, AiServiceClient $aiServiceClient): int
    {
        $mulaiNs = hrtime(true);

        $python = PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3';
        $cmd = [
            $python,
            '-m',
            'app.generator.simulasi_berjalan',
            '--seed',
            (string) $this->option('seed'),
            '--jumlah-slot',
            (string) $this->option('jumlah-slot'),
            '--jeda-detik',
            (string) $this->option('jeda-detik'),
        ];

        if ($this->option('tanggal')) {
            $cmd[] = '--tanggal';
            $cmd[] = (string) $this->option('tanggal');
        }
        if ($this->option('slot')) {
            $cmd[] = '--slot';
            $cmd[] = (string) $this->option('slot');
        }
        if ($this->option('database')) {
            $cmd[] = '--database';
            $cmd[] = (string) $this->option('database');
        }
        if ($this->option('allow-any-database')) {
            $cmd[] = '--allow-any-database';
        }

        $aiServicePath = base_path('../ai-service');
        $result = Process::path($aiServicePath)->run($cmd);

        if (! $result->successful()) {
            $this->error('Simulasi okupansi berjalan gagal: '.$result->errorOutput());

            return self::FAILURE;
        }

        $output = trim($result->output());
        $data = json_decode($output, true);
        $tanggal = (string) ($data['tanggal'] ?? $this->option('tanggal') ?: now('Asia/Jakarta')->toDateString());

        if (! ($data['slot_diabaikan'] ?? false) && $tanggal !== '') {
            $hasilKlasifikasi = $aiServiceClient->classify($tanggal, $tanggal);
            if (! $hasilKlasifikasi['sukses']) {
                $this->warn('Peringatan klasifikasi otomatis: '.$hasilKlasifikasi['pesan']);
            }
        }

        if ($this->option('ukur-dashboard')) {
            $analitikService->siapkanDataDashboard($tanggal, $tanggal);
        }

        $totalMs = round((hrtime(true) - $mulaiNs) / 1_000_000, 2);

        $this->info("Simulasi okupansi berjalan selesai dalam {$totalMs} ms (batas NFR-01: 5000 ms).");
        if (is_array($data)) {
            $this->line(json_encode(array_merge($data, [
                'total_latensi_ms' => $totalMs,
                'memenuhi_nfr_01' => $totalMs <= 5000.0,
            ]), JSON_UNESCAPED_SLASHES));
        }

        return self::SUCCESS;
    }
}
