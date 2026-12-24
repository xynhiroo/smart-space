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
        private ?AiServiceClient $aiServiceClient = null,
    ) {
    }

    private function penru(): PenruService
    {
        return $this->penruService ??= app(PenruService::class);
    }

    private function aiClient(): AiServiceClient
    {
        return $this->aiServiceClient ??= app(AiServiceClient::class);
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

        $sesiTerjadwal = $hasilPeriode->whereNotNull('schedule_id');
        $totalSesiTerjadwal = $sesiTerjadwal->count();
        $totalMenitTerjadwal = (int) $sesiTerjadwal->sum('menit_terjadwal');
        $totalMenitTerpakai = (int) $sesiTerjadwal->sum('menit_terpakai');
        $rataRataUtilisasiPct = null;
        $kategoriUtilisasiRata = null;

        if ($totalMenitTerjadwal > 0) {
            $rawRataPct = ($totalMenitTerpakai * 100) / $totalMenitTerjadwal;
            $rataRataUtilisasiPct = round($rawRataPct, 1);
            $kategoriUtilisasiRata = $this->tentukanKategori(
                $rawRataPct,
                (float) $ambang['utilization_low_max'],
                (float) $ambang['utilization_medium_max']
            );
        }

        $ringkasan = array_merge($this->hitungRingkasanStatus($hasilPeriode), [
            'total_sesi_terjadwal' => $totalSesiTerjadwal,
            'total_menit_terjadwal' => $totalMenitTerjadwal,
            'total_menit_terpakai' => $totalMenitTerpakai,
            'rata_rata_utilisasi_pct' => $rataRataUtilisasiPct,
            'kategori_utilisasi_rata' => $kategoriUtilisasiRata,
        ]);

        $sessionsByRoom = $sesiTerjadwal->groupBy('room_id');
        $utilisasiRuangan = $this->hitungUtilisasiDariKoleksi(
            $rooms,
            $sessionsByRoom,
            (float) $ambang['utilization_low_max'],
            (float) $ambang['utilization_medium_max']
        );

        $matriksJalurWaktu = $this->susunMatriksJalurWaktu($rooms, $hasilPeriode);
        $episodeLuarJadwal = $this->susunEpisodeLuarJadwal($hasilPeriode, $roomsById);
        $insight = $this->ambilInsight($tanggalMulai, $tanggalSelesai);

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
                        'intervals' => [],
                    ];
                    continue;
                }

                $counts = [
                    StatusRuangan::SESUAI_JADWAL => 0,
                    StatusRuangan::KOSONG_MESKI_TERJADWAL => 0,
                    StatusRuangan::DIPAKAI_DI_LUAR_JADWAL => 0,
                ];
                $intervals = [];
                foreach ($items as $row) {
                    if (isset($counts[$row->status])) {
                        $counts[$row->status]++;
                    }
                    $intervals[] = [
                        'mulai' => substr((string) $row->waktu_mulai, 0, 5),
                        'selesai' => substr((string) $row->waktu_selesai, 0, 5),
                        'status' => (string) $row->status,
                    ];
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
                    'intervals' => $intervals,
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
     * Menyiapkan data laporan Excel dan PDF untuk satu periode, opsional dibatasi satu atau beberapa ruang (SS3-07).
     * Memakai ulang hitungan dashboard, tanpa matriks jalur waktu, tanpa panggilan ke layanan AI,
     * dan tanpa pencocokan PENRU supaya cepat dan deterministik.
     *
     * @param  int|array<int, int>|null  $roomFilter
     * @return array<string, mixed>
     */
    public function siapkanDataLaporan(string $tanggalMulai, string $tanggalSelesai, int|array|null $roomFilter = null): array
    {
        $roomIds = null;
        if (is_int($roomFilter)) {
            $roomIds = [$roomFilter];
        } elseif (is_array($roomFilter) && count($roomFilter) > 0) {
            $roomIds = array_values(array_unique(array_map('intval', $roomFilter)));
        }

        $ambang = $this->ambilSemuaAmbangAktif();
        $rooms = Room::query()
            ->when($roomIds !== null, fn ($kueri) => $kueri->whereIn('id', $roomIds))
            ->orderBy('id')
            ->get(['id', 'nama_ruangan', 'lokasi', 'kapasitas', 'status']);
        $namaRuang = $rooms->pluck('nama_ruangan', 'id');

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
                'rule_id',
                'penjelasan'
            )
            ->whereBetween('tanggal', [$tanggalMulai, $tanggalSelesai])
            ->when($roomIds !== null, fn ($kueri) => $kueri->whereIn('room_id', $roomIds))
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai')
            ->orderBy('room_id')
            ->get();

        $ringkasan = $this->hitungRingkasanStatus($hasilPeriode);
        $utilisasiRuangan = $this->hitungUtilisasiDariKoleksi(
            $rooms,
            $hasilPeriode->whereNotNull('schedule_id')->groupBy('room_id'),
            (float) $ambang['utilization_low_max'],
            (float) $ambang['utilization_medium_max']
        );

        $rekapSesuaiJadwal = $rooms->map(function (Room $room) use ($hasilPeriode): array {
            $sesiRuang = $hasilPeriode->where('room_id', $room->id)->whereNotNull('schedule_id');
            $totalTerjadwal = $sesiRuang->count();
            $sesiSesuai = $sesiRuang->where('status', StatusRuangan::SESUAI_JADWAL);
            $jumlahSesuai = $sesiSesuai->count();
            $menitTerpakaiSesuai = (int) $sesiSesuai->sum('menit_terpakai');
            $persenSesuai = $totalTerjadwal > 0 ? round(($jumlahSesuai * 100) / $totalTerjadwal, 1) : null;

            return [
                'room_id' => $room->id,
                'nama_ruangan' => $room->nama_ruangan,
                'jumlah_sesuai_jadwal' => $jumlahSesuai,
                'total_sesi_terjadwal' => $totalTerjadwal,
                'persen_sesuai_jadwal' => $persenSesuai,
                'menit_terpakai' => $menitTerpakaiSesuai,
                'jam_terpakai' => round($menitTerpakaiSesuai / 60, 1),
            ];
        })->values()->all();

        $petaBaris = fn (object $row): array => [
            'ruang' => (string) $namaRuang->get($row->room_id, "Ruang #{$row->room_id}"),
            'tanggal' => (string) $row->tanggal,
            'mulai' => substr((string) $row->waktu_mulai, 0, 5),
            'selesai' => substr((string) $row->waktu_selesai, 0, 5),
            'menit_terjadwal' => (int) $row->menit_terjadwal,
            'menit_terpakai' => (int) $row->menit_terpakai,
            'rule_id' => (string) $row->rule_id,
            'penjelasan' => (string) $row->penjelasan,
        ];

        return [
            'ambang' => $ambang,
            'ringkasan' => $ringkasan,
            'utilisasiRuangan' => $utilisasiRuangan->values()->all(),
            'rekapSesuaiJadwal' => $rekapSesuaiJadwal,
            'sesiKosong' => $hasilPeriode->where('status', StatusRuangan::KOSONG_MESKI_TERJADWAL)->map($petaBaris)->values()->all(),
            'episodeLuarJadwal' => $hasilPeriode->where('status', StatusRuangan::DIPAKAI_DI_LUAR_JADWAL)->map($petaBaris)->values()->all(),
            'terakhirKomputasi' => $this->tanggalKomputasiTerakhir(),
        ];
    }
    public const PESAN_INSIGHT_TIDAK_TERSEDIA = 'Kesimpulan analisis belum dapat dimuat karena layanan analitik sedang tidak tersedia. Angka pada panel lain tetap ditampilkan dari data terakhir.';

    private const CATATAN_CADANGAN = 'Seluruh angka berasal dari data simulasi.';

    /**
     * Mengambil kesimpulan analisis dari layanan AI (GET /insights).
     *
     * Kalimat disusun di ai-service (satu sumber, dapat diuji per templat). Bila layanan mati,
     * timeout, atau bentuk respons tidak sesuai, dashboard tetap tampil dengan pesan cadangan.
     *
     * @return array{
     *     ringkasan_utama: string,
     *     sorotan_utilisasi: string|null,
     *     pola_sesi_kosong: string|null,
     *     episode_luar_jadwal: string|null,
     *     catatan_keterbatasan: string,
     *     tersedia: bool
     * }
     */
    public function ambilInsight(string $tanggalMulai, string $tanggalSelesai): array
    {
        $hasil = $this->aiClient()->insights($tanggalMulai, $tanggalSelesai);
        $data = $hasil['data'] ?? null;

        if (! $hasil['sukses'] || ! $this->insightValid($data)) {
            return $this->insightCadangan();
        }

        return [
            'ringkasan_utama' => $data['ringkasan_utama'],
            'sorotan_utilisasi' => is_string($data['sorotan_utilisasi'] ?? null) ? $data['sorotan_utilisasi'] : null,
            'pola_sesi_kosong' => is_string($data['pola_sesi_kosong'] ?? null) ? $data['pola_sesi_kosong'] : null,
            'episode_luar_jadwal' => is_string($data['episode_luar_jadwal'] ?? null) ? $data['episode_luar_jadwal'] : null,
            'catatan_keterbatasan' => $data['catatan_keterbatasan'],
            'tersedia' => true,
        ];
    }

    private function insightValid(mixed $data): bool
    {
        return is_array($data)
            && isset($data['ringkasan_utama'], $data['catatan_keterbatasan'])
            && is_string($data['ringkasan_utama'])
            && is_string($data['catatan_keterbatasan']);
    }

    /**
     * @return array<string, mixed>
     */
    private function insightCadangan(): array
    {
        return [
            'ringkasan_utama' => self::PESAN_INSIGHT_TIDAK_TERSEDIA,
            'sorotan_utilisasi' => null,
            'pola_sesi_kosong' => null,
            'episode_luar_jadwal' => null,
            'catatan_keterbatasan' => self::CATATAN_CADANGAN,
            'tersedia' => false,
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
