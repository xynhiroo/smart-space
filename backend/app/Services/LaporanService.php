<?php

namespace App\Services;

use App\Models\Room;
use App\Support\StatusRuangan;
use Illuminate\Support\Carbon;

/**
 * Merakit isi laporan (SS3-07) yang dipakai bersama oleh pratinjau, Excel, dan PDF.
 * Tanpa identitas individu (NFR-04): kolom dosen tidak pernah dibaca.
 */
class LaporanService
{
    public const JUDUL = 'Laporan Pemanfaatan Ruang Smart Space';

    public const LABEL_SUMBER = 'Data simulasi';

    public const CATATAN_RUANG_TUNGGAL = 'Ringkasan otomatis hanya tersedia untuk laporan seluruh ruang.';

    public const CATATAN_SIMULASI = 'Seluruh angka berasal dari data simulasi. Pemakaian ruangan yang disetujui secara manual melalui Tata Usaha tidak tercatat sebagai jadwal resmi sehingga dapat muncul sebagai pemakaian di luar jadwal.';

    public const ISI_RINGKASAN = 'ringkasan_utilisasi';

    public const ISI_STATUS_PER_RUANG = 'status_per_ruang';

    public const ISI_LUAR_JADWAL = 'pemakaian_luar_jadwal';

    public const ISI_INSIGHT = 'insight';

    public const SEMUA_ISI = [
        self::ISI_RINGKASAN,
        self::ISI_STATUS_PER_RUANG,
        self::ISI_LUAR_JADWAL,
        self::ISI_INSIGHT,
    ];

    public function __construct(
        private readonly AnalitikService $analitik,
        private readonly PeriodeService $periode,
    ) {
    }

    /**
     * @param  int|array<int, int>|null  $roomFilter
     * @param  array<int, string>|null  $isi
     * @return array<string, mixed>
     */
    public function susun(
        ?string $periode,
        ?string $mulaiKustom,
        ?string $selesaiKustom,
        int|array|null $roomFilter,
        ?array $isi = null,
    ): array {
        $kodePeriode = $this->periode->normalize((string) $periode);
        [$mulai, $selesai, $labelPeriode] = $this->periode->resolve($kodePeriode, $mulaiKustom, $selesaiKustom);

        $roomIds = $this->normalisasiRoomIds($roomFilter);
        $isiAktif = $this->normalisasiIsi($isi);
        $petaIsi = [
            self::ISI_RINGKASAN => in_array(self::ISI_RINGKASAN, $isiAktif, true),
            self::ISI_STATUS_PER_RUANG => in_array(self::ISI_STATUS_PER_RUANG, $isiAktif, true),
            self::ISI_LUAR_JADWAL => in_array(self::ISI_LUAR_JADWAL, $isiAktif, true),
            self::ISI_INSIGHT => in_array(self::ISI_INSIGHT, $isiAktif, true),
        ];

        $data = $this->analitik->siapkanDataLaporan($mulai, $selesai, $roomIds);
        $ringkasan = $data['ringkasan'];
        $total = $ringkasan['total_sesi'];
        $totalTerjadwal = $ringkasan[StatusRuangan::SESUAI_JADWAL] + $ringkasan[StatusRuangan::KOSONG_MESKI_TERJADWAL];
        $adaData = $total > 0;
        $persenSesuai = $adaData
            ? round(($ringkasan[StatusRuangan::SESUAI_JADWAL] * 100) / $total, 1)
            : 0.0;
        $persenSesuaiTerjadwal = $totalTerjadwal > 0
            ? round(($ringkasan[StatusRuangan::SESUAI_JADWAL] * 100) / $totalTerjadwal, 1)
            : 0.0;

        $ringkasanUtilisasi = $this->hitungRingkasanUtilisasi($data['utilisasiRuangan'], $data['ambang']);

        $ruangTerpilih = $roomIds !== null
            ? Room::whereIn('id', $roomIds)->orderBy('nama_ruangan')->get(['id', 'nama_ruangan'])
            : collect();
        $ruangLabel = $this->susunLabelRuang($roomIds, $ruangTerpilih);

        $kesimpulan = ($adaData && $petaIsi[self::ISI_INSIGHT])
            ? $this->susunKesimpulan($roomIds, $mulai, $selesai)
            : ['baris' => [], 'catatan' => self::CATATAN_SIMULASI];

        $periodePendek = match ($kodePeriode) {
            'hari_ini' => 'Hari ini',
            '7_hari' => 'Minggu ini',
            'kustom' => 'Kustom',
            default => 'Semester',
        };

        return [
            'judul' => self::JUDUL,
            'label_sumber' => self::LABEL_SUMBER,
            'periode_kode' => $kodePeriode,
            'periode_pendek' => $periodePendek,
            'periode_label' => $labelPeriode,
            'rentang_label' => $this->formatRentangIndonesia($mulai, $selesai),
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'room_id' => $roomIds !== null && count($roomIds) === 1 ? $roomIds[0] : null,
            'room_ids' => $roomIds ?? [],
            'ruang_label' => $ruangLabel,
            'tanggal_cetak' => Carbon::now(config('app.timezone'))->locale('id')->isoFormat('D MMMM YYYY, HH.mm').' WIB',
            'ada_data' => $adaData,
            'ambang' => $data['ambang'],
            'ringkasan' => $ringkasan,
            'total_sesi_terjadwal' => $totalTerjadwal,
            'ringkasan_utilisasi' => $ringkasanUtilisasi,
            'persen_sesuai' => $persenSesuai,
            'persen_sesuai_terjadwal' => $persenSesuaiTerjadwal,
            'utilisasi' => $data['utilisasiRuangan'],
            'rekap_sesuai_jadwal' => $data['rekapSesuaiJadwal'] ?? [],
            'sesi_kosong' => $data['sesiKosong'],
            'episode_luar_jadwal' => $data['episodeLuarJadwal'],
            'terakhir_komputasi' => $data['terakhirKomputasi'],
            'kesimpulan' => $kesimpulan,
            'isi' => $isiAktif,
            'peta_isi' => $petaIsi,
        ];
    }

    /**
     * @param  array<string, mixed>  $laporan
     */
    public function namaBerkas(array $laporan, string $ekstensi): string
    {
        $nama = "laporan-smart-space-{$laporan['tanggal_mulai']}-sd-{$laporan['tanggal_selesai']}";

        $roomIds = $laporan['room_ids'] ?? null;
        if (is_array($roomIds) && count($roomIds) === 1) {
            $nama .= "-ruang-{$roomIds[0]}";
        } elseif ($laporan['room_id'] !== null) {
            $nama .= "-ruang-{$laporan['room_id']}";
        } elseif (is_array($roomIds) && count($roomIds) > 1) {
            $nama .= '-'.count($roomIds).'-ruang';
        }

        return "{$nama}.{$ekstensi}";
    }

    /**
     * Format rentang tanggal Bahasa Indonesia tanpa em-dash, contoh: "17 Desember - 23 Desember 2026".
     */
    public function formatRentangIndonesia(string $mulai, string $selesai): string
    {
        $awal = Carbon::parse($mulai)->locale('id');
        $akhir = Carbon::parse($selesai)->locale('id');

        if ($awal->isSameDay($akhir)) {
            return $awal->translatedFormat('j F Y');
        }

        if ($awal->year === $akhir->year) {
            return $awal->translatedFormat('j F').' - '.$akhir->translatedFormat('j F Y');
        }

        return $awal->translatedFormat('j F Y').' - '.$akhir->translatedFormat('j F Y');
    }

    /**
     * @param  int|array<int, int>|null  $roomFilter
     * @return array<int, int>|null
     */
    private function normalisasiRoomIds(int|array|null $roomFilter): ?array
    {
        if (is_int($roomFilter)) {
            return [$roomFilter];
        }

        if (is_array($roomFilter) && count($roomFilter) > 0) {
            return array_values(array_unique(array_map('intval', $roomFilter)));
        }

        return null;
    }

    /**
     * @param  array<int, string>|null  $isi
     * @return array<int, string>
     */
    private function normalisasiIsi(?array $isi): array
    {
        if ($isi === null) {
            return self::SEMUA_ISI;
        }

        return array_values(array_unique(array_filter(
            $isi,
            fn ($item): bool => is_string($item) && in_array($item, self::SEMUA_ISI, true)
        )));
    }

    /**
     * @param  array<int, int>|null  $roomIds
     * @param  \Illuminate\Support\Collection<int, Room>  $ruangTerpilih
     */
    private function susunLabelRuang(?array $roomIds, $ruangTerpilih): string
    {
        if ($roomIds === null) {
            return 'Semua ruang';
        }

        if ($ruangTerpilih->count() === 1) {
            return (string) $ruangTerpilih->first()->nama_ruangan;
        }

        if ($ruangTerpilih->count() <= 3 && $ruangTerpilih->isNotEmpty()) {
            return $ruangTerpilih->pluck('nama_ruangan')->implode(', ');
        }

        return count($roomIds).' ruangan terpilih';
    }

    /**
     * @param  array<int, array<string, mixed>>  $utilisasiRuangan
     * @param  array<string, int>  $ambang
     * @return array<string, mixed>
     */
    private function hitungRingkasanUtilisasi(array $utilisasiRuangan, array $ambang): array
    {
        $koleksi = collect($utilisasiRuangan);
        $totalMenitTerjadwal = (int) $koleksi->sum('menit_terjadwal');
        $totalMenitTerpakai = (int) $koleksi->sum('menit_terpakai');
        $utilisasiPct = null;
        $kategori = null;

        if ($totalMenitTerjadwal > 0) {
            $rawPct = ($totalMenitTerpakai * 100) / $totalMenitTerjadwal;
            $utilisasiPct = round($rawPct, 1);
            $kategori = $this->analitik->tentukanKategori(
                $rawPct,
                (float) $ambang['utilization_low_max'],
                (float) $ambang['utilization_medium_max']
            );
        }

        return [
            'jumlah_ruangan' => $koleksi->count(),
            'menit_terjadwal' => $totalMenitTerjadwal,
            'menit_terpakai' => $totalMenitTerpakai,
            'jam_terjadwal' => round($totalMenitTerjadwal / 60, 1),
            'jam_terpakai' => round($totalMenitTerpakai / 60, 1),
            'utilisasi_pct' => $utilisasiPct,
            'kategori' => $kategori,
        ];
    }

    /**
     * Ringkasan otomatis hanya untuk laporan seluruh ruang, karena /insights belum punya filter ruang.
     *
     * @param  array<int, int>|null  $roomIds
     * @return array{baris: array<int, string>, catatan: string}
     */
    private function susunKesimpulan(?array $roomIds, string $mulai, string $selesai): array
    {
        if ($roomIds !== null) {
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

        $baris = array_map(fn (string $teks): string => $this->formatTeksIndonesia($teks), $baris);
        $catatan = $this->formatTeksIndonesia((string) ($insight['catatan_keterbatasan'] ?? self::CATATAN_SIMULASI));

        return [
            'baris' => $baris,
            'catatan' => $catatan,
        ];
    }

    /**
     * Merapikan tanda hubung dan format desimal Inggris ke standar Indonesia (NFR-05)
     * tanpa mengubah fakta, nilai angka, atau kode aturan.
     */
    private function formatTeksIndonesia(string $teks): string
    {
        $teks = str_replace(['—', '–'], '-', $teks);

        // Ubah angka dengan titik desimal Inggris yang diikuti persen atau satuan jam/menit
        $teks = (string) preg_replace('/(\d+)\.(\d+)(?=%|\s+(?:jam|menit|persen)\b)/i', '$1,$2', $teks);

        return $teks;
    }
}
