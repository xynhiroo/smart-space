<?php

namespace App\Console\Commands;

use App\Models\MahasiswaAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class GenerateMahasiswaCommand extends Command
{
    /**
     * Nama dan tanda tangan perintah console.
     *
     * @var string
     */
    protected $signature = 'smartspace:generate-mahasiswa
                            {--jumlah=1000 : Jumlah akun mahasiswa yang dibangkitkan}
                            {--awalan=331259 : Prefiks 6 digit NIM uji agar tidak bentrok dengan NIM asli}
                            {--password=password123 : Kata sandi bersama untuk akun uji}
                            {--ekspor= : Path relatif di dalam storage/app/ untuk menyimpan CSV kredensial (mis. akun_mahasiswa_uji.csv)}
                            {--bersihkan : Hapus semua akun mahasiswa uji dengan prefiks tersebut}
                            {--force : Paksa jalankan di environment production}';

    /**
     * Deskripsi perintah console.
     *
     * @var string
     */
    protected $description = 'Membangkitkan atau membersihkan akun dummy Mahasiswa untuk pengujian Smart Space';

    /**
     * Eksekusi perintah console.
     */
    public function handle(): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Perintah ini ditolak di environment production. Gunakan opsi --force apabila benar-benar diperlukan.');

            return self::FAILURE;
        }

        $awalan = trim((string) $this->option('awalan'));
        if ($awalan === '') {
            $this->error('Opsi --awalan tidak boleh kosong.');

            return self::FAILURE;
        }

        if ($this->option('bersihkan')) {
            $jumlahTerhapus = MahasiswaAccount::where('nim', 'like', $awalan.'%')
                ->whereNotIn('nim', ['3312501036', '3312501059', '3312501001'])
                ->delete();
            $this->info("Berhasil menghapus {$jumlahTerhapus} akun mahasiswa uji dengan awalan {$awalan}.");

            return self::SUCCESS;
        }

        $jumlah = (int) $this->option('jumlah');
        if ($jumlah < 1) {
            $this->error('Opsi --jumlah harus bernilai minimal 1.');

            return self::FAILURE;
        }

        $password = (string) $this->option('password');
        if ($password === '') {
            $this->error('Opsi --password tidak boleh kosong.');

            return self::FAILURE;
        }

        $passwordHash = Hash::make($password);
        $waktuSekarang = now();

        $baris = [];
        $kredensial = [];
        for ($urutan = 1; $urutan <= $jumlah; $urutan++) {
            $nim = $awalan.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
            $baris[] = [
                'nim' => $nim,
                'password_hash' => $passwordHash,
                'created_at' => $waktuSekarang,
                'updated_at' => $waktuSekarang,
            ];
            $kredensial[] = [$nim, $password];
        }

        $totalDisisipkan = 0;
        foreach (array_chunk($baris, 500) as $potongan) {
            $totalDisisipkan += MahasiswaAccount::insertOrIgnore($potongan);
        }

        $dilewati = $jumlah - $totalDisisipkan;
        $this->info("Proses selesai: {$totalDisisipkan} akun mahasiswa baru disisipkan (awalan {$awalan}), {$dilewati} dilewati karena sudah ada.");

        $ekspor = trim((string) ($this->option('ekspor') ?? ''));
        if ($ekspor !== '') {
            $pathRelatif = ltrim(str_replace('\\', '/', $ekspor), '/');
            if (str_contains($pathRelatif, '..')) {
                $this->error('Path ekspor tidak valid.');

                return self::FAILURE;
            }

            $pathLengkap = storage_path('app/'.$pathRelatif);
            File::ensureDirectoryExists(dirname($pathLengkap));

            $berkas = fopen($pathLengkap, 'w');
            if ($berkas === false) {
                $this->error("Gagal membuka berkas ekspor: {$pathLengkap}");

                return self::FAILURE;
            }

            fputcsv($berkas, ['nim', 'password']);
            foreach ($kredensial as $item) {
                fputcsv($berkas, $item);
            }
            fclose($berkas);

            $this->info("Kredensial CSV berhasil diekspor ke: {$pathLengkap}");
        }

        return self::SUCCESS;
    }
}
