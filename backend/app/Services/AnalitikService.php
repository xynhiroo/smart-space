<?php

namespace App\Services;

use App\Models\Room;
use App\Models\ThresholdSetting;
use App\Support\StatusRuangan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AnalitikService
{
    public const KATEGORI_RENDAH = 'rendah';
    public const KATEGORI_SEDANG = 'sedang';
    public const KATEGORI_TINGGI = 'tinggi';

    public function __construct(
        private ?PenruService $penruService = null,
    ) {
    }

    private function penru(): PenruService
    {
        return $this->penruService ??= app(PenruService::class);
    }

    /**
     * Mengambil ambang batas utilisasi (utilization_low_max dan utilization_medium_max)
     * dari tabel threshold_settings secara dinamis.
     *
     * @return array{batas_rendah: float, batas_sedang: float}
     */
    public function ambilAmbangBatas(): array
    {
        $settings = ThresholdSetting::whereIn('key', [
            'utilization_low_max',
            'utilization_medium_max',
        ])->pluck('value', 'key');

        if (! isset($settings['utilization_low_max'], $settings['utilization_medium_max'])) {
            throw new InvalidArgumentException(
                'Pengaturan ambang batas wajib (utilization_low_max / utilization_medium_max) belum tersedia di threshold_settings.'
            );
        }

        if (! is_numeric($settings['utilization_low_max']) || ! is_numeric($settings['utilization_medium_max'])) {
            throw new InvalidArgumentException('Nilai utilization_low_max dan utilization_medium_max harus berupa angka.');
        }

        $batasRendah = (float) $settings['utilization_low_max'];
        $batasSedang = (float) $settings['utilization_medium_max'];

        if ($batasRendah < 0 || $batasSedang > 100 || $batasRendah >= $batasSedang) {
            throw new InvalidArgumentException('Ambang batas_rendah dan batas_sedang harus memenuhi 0 <= batas_rendah < batas_sedang <= 100.');
        }

        return [
            'batas_rendah' => $batasRendah,
            'batas_sedang' => $batasSedang,
        ];
    }

    /**
     * Mengambil seluruh nilai ambang aktif dari threshold_settings untuk tampilan dan analitik.
     *
     * @return array{
     *     empty_min_occupied_minutes: int,
     *     outside_schedule_min_minutes: int,
     *     utilization_low_min: int,
     *     utilization_low_max: int,
     *     utilization_medium_min: int,
     *     utilization_medium_max: int,
     *     utilization_high_min: int,
     *     utilization_high_max: int
     * }
     */
    public function ambilSemuaAmbangAktif(): array
    {
        $batas = $this->ambilAmbangBatas();

        $settings = ThresholdSetting::whereIn('key', [
            'empty_min_occupied_minutes',
            'outside_schedule_min_minutes',
        ])->pluck('value', 'key');

        $missing = array_values(array_filter(
            ['empty_min_occupied_minutes', 'outside_schedule_min_minutes'],
            fn (string $k): bool => ! isset($settings[$k])
        ));
        if ($missing !== []) {
            throw new InvalidArgumentException(
                'Pengaturan ambang batas wajib belum tersedia di threshold_settings: ' . implode(', ', $missing) . '.'
            );
        }

        $lowMax = (int) $batas['batas_rendah'];
        $mediumMax = (int) $batas['batas_sedang'];

        return [
            'empty_min_occupied_minutes' => (int) $settings['empty_min_occupied_minutes'],
            'outside_schedule_min_minutes' => (int) $settings['outside_schedule_min_minutes'],
            'utilization_low_min' => 0,
            'utilization_low_max' => $lowMax,
            'utilization_medium_min' => $lowMax + 1,
            'utilization_medium_max' => $mediumMax,
            'utilization_high_min' => $mediumMax + 1,
            'utilization_high_max' => 100,
        ];
    }

    /**
     * Menentukan kategori utilisasi berdasarkan ambang dinamis (DATA_CONTRACT Bagian 10).
     * <= batas_rendah -> rendah, <= batas_sedang -> sedang, selebihnya -> tinggi.
     */
    public function tentukanKategori(?float $utilisasiPct, float $batasRendah, float $batasSedang): ?string
    {
        if ($utilisasiPct === null) {
            return null;
        }

        if ($utilisasiPct <= $batasRendah) {
            return self::KATEGORI_RENDAH;
        }

        if ($utilisasiPct <= $batasSedang) {
            return self::KATEGORI_SEDANG;
        }

        return self::KATEGORI_TINGGI;
    }

    /**
     * Menghitung ringkasan jumlah sesi per status dari koleksi hasil periode.
     *
     * @param Collection<int, object> $hasilPeriode
     * @return array{
     *     sesuai_jadwal: int,
     *     kosong_meski_terjadwal: int,
     *     dipakai_di_luar_jadwal: int,
     *     total_sesi: int
     * }
     */
    private function hitungRingkasanStatus(Collection $hasilPeriode): array
    {
        $counts = $hasilPeriode->countBy('status');
        $sesuaiJadwal = (int) ($counts->get(StatusRuangan::SESUAI_JADWAL, 0));
        $kosongMeskiTerjadwal = (int) ($counts->get(StatusRuangan::KOSONG_MESKI_TERJADWAL, 0));
        $dipakaiDiLuarJadwal = (int) ($counts->get(StatusRuangan::DIPAKAI_DI_LUAR_JADWAL, 0));

        return [
            StatusRuangan::SESUAI_JADWAL => $sesuaiJadwal,
            StatusRuangan::KOSONG_MESKI_TERJADWAL => $kosongMeskiTerjadwal,
            StatusRuangan::DIPAKAI_DI_LUAR_JADWAL => $dipakaiDiLuarJadwal,
            'total_sesi' => $sesuaiJadwal + $kosongMeskiTerjadwal + $dipakaiDiLuarJadwal,
        ];
    }

    /**
     * Menghitung statistik utilisasi dari koleksi ruang dan sesi yang sudah dimuat.
     *
     * @param Collection<int, Room> $rooms
     * @param Collection<int, Collection<int, object>> $sessionsByRoom
     */
    private function hitungUtilisasiDariKoleksi(
        Collection $rooms,
        Collection $sessionsByRoom,
        float $batasRendah,
        float $batasSedang
    ): Collection {
        return $rooms->map(function (Room $room) use ($sessionsByRoom, $batasRendah, $batasSedang) {
            $roomSessions = $sessionsByRoom->get($room->id, collect());

            $totalTerjadwal = (int) $roomSessions->sum('menit_terjadwal');
            $totalTerpakai = (int) $roomSessions->sum('menit_terpakai');
            $selisihMenit = $totalTerjadwal - $totalTerpakai;

            $utilisasiPct = null;
            $kategori = null;

            if ($totalTerjadwal > 0) {
                $rawPct = ($totalTerpakai * 100) / $totalTerjadwal;
                $utilisasiPct = round($rawPct, 2);
                $kategori = $this->tentukanKategori($rawPct, $batasRendah, $batasSedang);
            }

            // Hitung statistik harian (rata-rata, min, max harian)
            $dailyStats = $roomSessions->groupBy('tanggal')->map(function (Collection $daySessions) {
                $dayTerjadwal = (int) $daySessions->sum('menit_terjadwal');
                $dayTerpakai = (int) $daySessions->sum('menit_terpakai');
                if ($dayTerjadwal === 0) {
                    return null;
                }
                return ($dayTerpakai * 100) / $dayTerjadwal;
            })->filter(fn ($pct) => $pct !== null);

            $rataRataHarian = null;
            $minHarian = null;
            $maxHarian = null;

            if ($dailyStats->isNotEmpty()) {
                $rataRataHarian = round($dailyStats->average(), 2);
                $minHarian = round($dailyStats->min(), 2);
                $maxHarian = round($dailyStats->max(), 2);
            }

            return [
                'room_id' => $room->id,
                'nama_ruangan' => $room->nama_ruangan,
                'menit_terjadwal' => $totalTerjadwal,
                'menit_terpakai' => $totalTerpakai,
                'selisih_menit' => $selisihMenit,
                'utilisasi_pct' => $utilisasiPct,
                'kategori' => $kategori,
                'rata_rata_harian_pct' => $rataRataHarian,
                'min_harian_pct' => $minHarian,
                'max_harian_pct' => $maxHarian,
            ];
        })->keyBy('room_id');
    }

    /**
     * Menyiapkan seluruh data analitik Dashboard Admin dalam satu kali muat koleksi ruang dan hasil periode.
     *
     * @return array<string, mixed>
     */
    public function siapkanDataDashboard(string $tanggalMulai, string $tanggalSelesai): array
    {
        $ambang = $this->ambilSemuaAmbangAktif();
        $rooms = Room::orderBy('id')->get(['id', 'nama_ruangan', 'lokasi', 'kapasitas', 'status']);
        $roomsById = $rooms->keyBy('id');

        $hasilPeriode = DB::table('classification_results')
            ->select(
                'id',
                'room_id',
                'schedule_id',
                'tanggal',
                'waktu_mulai',
                'waktu_selesai',
                'status',
                'menit_terjadwal',
                'menit_terpakai',
                'utilisasi_pct',
                'rule_id',
                'penjelasan'
            )
            ->whereBetween('tanggal', [$tanggalMulai, $tanggalSelesai])
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai')
            ->get();

        $ringkasan = $this->hitungRingkasanStatus($hasilPeriode);

        $sessionsByRoom = $hasilPeriode->whereNotNull('schedule_id')->groupBy('room_id');
        $utilisasiRuangan = $this->hitungUtilisasiDariKoleksi(
            $rooms,
            $sessionsByRoom,
            (float) $ambang['utilization_low_max'],
            (float) $ambang['utilization_medium_max']
        );

        $matriksJalurWaktu = $this->susunMatriksJalurWaktu($rooms, $hasilPeriode);
        $episodeLuarJadwal = $this->susunEpisodeLuarJadwal($hasilPeriode, $roomsById);
        $insight = $this->susunInsightDeterministik(
            $ringkasan,
            $utilisasiRuangan,
            $episodeLuarJadwal,
            $tanggalMulai,
            $tanggalSelesai
        );

        return [
            'ambang' => $ambang,
            'ringkasan' => $ringkasan,
            'utilisasiRuangan' => $utilisasiRuangan,
            'matriksJalurWaktu' => $matriksJalurWaktu,
            'episodeLuarJadwal' => $episodeLuarJadwal,
            'insight' => $insight,
            'terakhirKomputasi' => $this->tanggalKomputasiTerakhir(),
        ];
    }

    /**
     * Menyusun struktur matriks jalur waktu per ruang per hari untuk CSS Grid.
     *
     * @param Collection<int, Room> $rooms
     * @param Collection<int, object> $hasilPeriode
     * @return array{dates: array<int, array{date: string, label: string, day: string}>, rows: array<int, array<string, mixed>>}
     */
    public function susunMatriksJalurWaktu(Collection $rooms, Collection $hasilPeriode): array
    {
        if ($hasilPeriode->isEmpty() || $rooms->isEmpty()) {
            return ['dates' => [], 'rows' => []];
        }

        $uniqueDates = $hasilPeriode->pluck('tanggal')->unique()->sort()->values();
        $dates = $uniqueDates->map(function (string $dateStr): array {
            $carbon = Carbon::parse($dateStr);

            return [
                'date' => $dateStr,
                'label' => $carbon->format('d/m'),
                'day' => $carbon->locale('id')->isoFormat('ddd'),
            ];
        })->all();

        $grouped = [];
        foreach ($hasilPeriode as $item) {
            $grouped[$item->room_id][$item->tanggal][] = $item;
        }

        $rows = $rooms->map(function (Room $room) use ($uniqueDates, $grouped): array {
            $cells = [];

            foreach ($uniqueDates as $dateStr) {
                $items = $grouped[$room->id][$dateStr] ?? [];
                if (empty($items)) {
                    $cells[$dateStr] = [
                        'status' => 'tanpa_sesi',
                        'count' => 0,
                        'detail' => 'Tidak ada sesi tercatat',
                    ];
                    continue;
                }

                $counts = [
                    StatusRuangan::SESUAI_JADWAL => 0,
                    StatusRuangan::KOSONG_MESKI_TERJADWAL => 0,
                    StatusRuangan::DIPAKAI_DI_LUAR_JADWAL => 0,
                ];
                foreach ($items as $row) {
                    if (isset($counts[$row->status])) {
                        $counts[$row->status]++;
                    }
                }

                if ($counts[StatusRuangan::DIPAKAI_DI_LUAR_JADWAL] > 0) {
                    $dominantStatus = StatusRuangan::DIPAKAI_DI_LUAR_JADWAL;
                } elseif ($counts[StatusRuangan::KOSONG_MESKI_TERJADWAL] > 0) {
                    $dominantStatus = StatusRuangan::KOSONG_MESKI_TERJADWAL;
                } else {
                    $dominantStatus = StatusRuangan::SESUAI_JADWAL;
                }

                $cells[$dateStr] = [
                    'status' => $dominantStatus,
                    'count' => count($items),
                    'detail' => sprintf(
                        '%s (%d sesi: %d sesuai, %d kosong, %d luar jadwal)',
                        $room->nama_ruangan,
                        count($items),
                        $counts[StatusRuangan::SESUAI_JADWAL],
                        $counts[StatusRuangan::KOSONG_MESKI_TERJADWAL],
                        $counts[StatusRuangan::DIPAKAI_DI_LUAR_JADWAL]
                    ),
                ];
            }

            return [
                'room_id' => $room->id,
                'nama_ruangan' => $room->nama_ruangan,
                'lokasi' => $room->lokasi,
                'cells' => $cells,
            ];
        })->all();

        return ['dates' => $dates, 'rows' => $rows];
    }

    /**
     * Menyaring episode berstatus dipakai_di_luar_jadwal untuk panel 'Perlu Ditinjau' (FR-10).
     *
     * @param Collection<int, object> $hasilPeriode
     * @param Collection<int, Room> $roomsById
     * @return array<int, array<string, mixed>>
     */
    public function susunEpisodeLuarJadwal(Collection $hasilPeriode, Collection $roomsById): array
    {
        return $hasilPeriode
            ->where('status', StatusRuangan::DIPAKAI_DI_LUAR_JADWAL)
            ->sortByDesc(fn (object $row): string => $row->tanggal . ' ' . $row->waktu_mulai)
            ->values()
            ->map(function (object $row) use ($roomsById): array {
                $room = $roomsById->get($row->room_id);
                $namaRuangan = $room?->nama_ruangan ?? "Ruang #{$row->room_id}";
                $tanggalFormatted = Carbon::parse($row->tanggal)->locale('id')->isoFormat('D MMM YYYY');
                $penruMatch = $this->penru()->cariPeminjamanSah(
                    $namaRuangan,
                    (string) $row->tanggal,
                    (string) $row->waktu_mulai,
                    (string) $row->waktu_selesai
                );

                return [
                    'room_id' => $row->room_id,
                    'nama_ruangan' => $namaRuangan,
                    'lokasi' => $room?->lokasi,
                    'tanggal' => $row->tanggal,
                    'tanggal_label' => $tanggalFormatted,
                    'waktu_mulai' => substr((string) $row->waktu_mulai, 0, 5),
                    'waktu_selesai' => substr((string) $row->waktu_selesai, 0, 5),
                    'durasi_menit' => (int) $row->menit_terpakai,
                    'rule_id' => $row->rule_id,
                    'penjelasan' => $row->penjelasan,
                    'penru' => $penruMatch,
                ];
            })
            ->all();
    }

    /**
     * Menyusun ringkasan insight deterministik berbasis angka periode (netral dan deskriptif).
     *
     * @param array{sesuai_jadwal: int, kosong_meski_terjadwal: int, dipakai_di_luar_jadwal: int, total_sesi: int} $ringkasan
     * @param Collection<int, array<string, mixed>> $utilisasiRuangan
     * @param array<int, array<string, mixed>> $episodeLuarJadwal
     * @return array{ringkasan_utama: string, sorotan_utilisasi: string|null, catatan_keterbatasan: string}
     */
    public function susunInsightDeterministik(
        array $ringkasan,
        Collection $utilisasiRuangan,
        array $episodeLuarJadwal,
        string $tanggalMulai,
        string $tanggalSelesai
    ): array {
        $catatan = 'Seluruh angka berasal dari data simulasi. Pemakaian ruangan yang disetujui secara manual melalui Tata Usaha tidak tercatat sebagai jadwal resmi sehingga dapat muncul sebagai pemakaian di luar jadwal.';

        if ($ringkasan['total_sesi'] === 0) {
            return [
                'ringkasan_utama' => "Belum ada data hasil klasifikasi pada periode {$tanggalMulai} sampai {$tanggalSelesai}.",
                'sorotan_utilisasi' => null,
                'catatan_keterbatasan' => $catatan,
            ];
        }

        $persenSesuai = round(($ringkasan[StatusRuangan::SESUAI_JADWAL] * 100) / $ringkasan['total_sesi'], 1);
        $ringkasanUtama = sprintf(
            'Pada periode %s s.d. %s tercatat %d sesi: %d sesi sesuai jadwal (%.1f%%), %d sesi kosong meski terjadwal, dan %d episode dipakai di luar jadwal.',
            $tanggalMulai,
            $tanggalSelesai,
            $ringkasan['total_sesi'],
            $ringkasan[StatusRuangan::SESUAI_JADWAL],
            $persenSesuai,
            $ringkasan[StatusRuangan::KOSONG_MESKI_TERJADWAL],
            count($episodeLuarJadwal)
        );

        $terhitung = $utilisasiRuangan->filter(fn (array $r): bool => $r['utilisasi_pct'] !== null);
        $sorotanUtilisasi = null;

        if ($terhitung->isNotEmpty()) {
            $tertinggi = $terhitung->sortByDesc('utilisasi_pct')->first();
            $terendah = $terhitung->sortBy('utilisasi_pct')->first();

            $jamPakaiTinggi = round($tertinggi['menit_terpakai'] / 60, 1);
            $jamJadwalTinggi = round($tertinggi['menit_terjadwal'] / 60, 1);
            $jamPakaiRendah = round($terendah['menit_terpakai'] / 60, 1);
            $jamJadwalRendah = round($terendah['menit_terjadwal'] / 60, 1);

            if ($tertinggi['room_id'] === $terendah['room_id']) {
                $sorotanUtilisasi = sprintf(
                    'Ruang %s dijadwalkan %.1f jam dan terpakai %.1f jam (utilisasi %.1f%%).',
                    $tertinggi['nama_ruangan'],
                    $jamJadwalTinggi,
                    $jamPakaiTinggi,
                    $tertinggi['utilisasi_pct']
                );
            } else {
                $sorotanUtilisasi = sprintf(
                    'Utilisasi tertinggi tercatat pada %s (terpakai %.1f jam dari %.1f jam terjadwal; %.1f%%), sedangkan yang terendah pada %s (terpakai %.1f jam dari %.1f jam terjadwal; %.1f%%).',
                    $tertinggi['nama_ruangan'],
                    $jamPakaiTinggi,
                    $jamJadwalTinggi,
                    $tertinggi['utilisasi_pct'],
                    $terendah['nama_ruangan'],
                    $jamPakaiRendah,
                    $jamJadwalRendah,
                    $terendah['utilisasi_pct']
                );
            }
        }

        return [
            'ringkasan_utama' => $ringkasanUtama,
            'sorotan_utilisasi' => $sorotanUtilisasi,
            'catatan_keterbatasan' => $catatan,
        ];
    }

    /**
     * Mengambil tanggal komputasi klasifikasi terakhir yang ada di database.
     */
    public function tanggalKomputasiTerakhir(): ?string
    {
        return DB::table('classification_results')
            ->max('computed_at');
    }
}
