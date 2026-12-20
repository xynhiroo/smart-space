<?php

namespace App\Services;

use App\Models\Room;
use App\Support\StatusRuangan;
use Illuminate\Support\Carbon;

/**
 * Merakit isi laporan (SS3-07) yang dipakai bersama oleh Excel dan PDF.
 * Tanpa identitas individu (NFR-04): kolom dosen tidak pernah dibaca.
 */
class LaporanService
{
    public const JUDUL = 'Laporan Pemanfaatan Ruang Smart Space';

    public const LABEL_SUMBER = 'Data simulasi';

    public const CATATAN_RUANG_TUNGGAL = 'Ringkasan otomatis hanya tersedia untuk laporan seluruh ruang.';

    public const CATATAN_SIMULASI = 'Seluruh angka berasal dari data simulasi. Pemakaian ruangan yang disetujui secara manual melalui Tata Usaha tidak tercatat sebagai jadwal resmi sehingga dapat muncul sebagai pemakaian di luar jadwal.';

    public function __construct(
        private readonly AnalitikService $analitik,
        private readonly PeriodeService $periode,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function susun(?string $periode, ?string $mulaiKustom, ?string $selesaiKustom, ?int $roomId): array
    {
        $kodePeriode = $this->periode->normalize((string) $periode);
        [$mulai, $selesai, $labelPeriode] = $this->periode->resolve($kodePeriode, $mulaiKustom, $selesaiKustom);

        $data = $this->analitik->siapkanDataLaporan($mulai, $selesai, $roomId);
        $ringkasan = $data['ringkasan'];
        $total = $ringkasan['total_sesi'];
        $adaData = $total > 0;
        $persenSesuai = $adaData
            ? round(($ringkasan[StatusRuangan::SESUAI_JADWAL] * 100) / $total, 1)
            : 0.0;

        $ruang = $roomId !== null ? Room::find($roomId) : null;
        $kesimpulan = $adaData
            ? $this->susunKesimpulan($roomId, $mulai, $selesai)
            : ['baris' => [], 'catatan' => self::CATATAN_SIMULASI];

        return [
            'judul' => self::JUDUL,
            'label_sumber' => self::LABEL_SUMBER,
            'periode_label' => $labelPeriode,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'room_id' => $roomId,
            'ruang_label' => $ruang?->nama_ruangan ?? 'Semua ruang',
            'tanggal_cetak' => Carbon::now(config('app.timezone'))->locale('id')->isoFormat('D MMMM YYYY, HH.mm').' WIB',
            'ada_data' => $adaData,
            'ambang' => $data['ambang'],
            'ringkasan' => $ringkasan,
            'persen_sesuai' => $persenSesuai,
            'utilisasi' => $data['utilisasiRuangan'],
            'sesi_kosong' => $data['sesiKosong'],
            'episode_luar_jadwal' => $data['episodeLuarJadwal'],
            'terakhir_komputasi' => $data['terakhirKomputasi'],
            'kesimpulan' => $kesimpulan,
        ];
    }

    /**
     * @param  array<string, mixed>  $laporan
     */
    public function namaBerkas(array $laporan, string $ekstensi): string
    {
        $nama = "laporan-smart-space-{$laporan['tanggal_mulai']}-sd-{$laporan['tanggal_selesai']}";

        if ($laporan['room_id'] !== null) {
            $nama .= "-ruang-{$laporan['room_id']}";
        }

        return "{$nama}.{$ekstensi}";
    }

    /**
     * Ringkasan otomatis hanya untuk laporan seluruh ruang, karena /insights belum punya filter ruang.
     *
     * @return array{baris: array<int, string>, catatan: string}
     */
    private function susunKesimpulan(?int $roomId, string $mulai, string $selesai): array
    {
        if ($roomId !== null) {
            return ['baris' => [self::CATATAN_RUANG_TUNGGAL], 'catatan' => self::CATATAN_SIMULASI];
        }

        $insight = $this->analitik->ambilInsight($mulai, $selesai);
        $baris = array_values(array_filter(
            [
                $insight['ringkasan_utama'] ?? null,
                $insight['sorotan_utilisasi'] ?? null,
                $insight['pola_sesi_kosong'] ?? null,
                $insight['episode_luar_jadwal'] ?? null,
            ],
            fn ($teks): bool => is_string($teks) && $teks !== ''
        ));

        return [
            'baris' => $baris,
            'catatan' => (string) ($insight['catatan_keterbatasan'] ?? self::CATATAN_SIMULASI),
        ];
    }
}
