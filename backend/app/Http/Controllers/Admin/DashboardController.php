<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\AiServiceClient;
use App\Services\AnalitikService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public const DEFAULT_SEMESTER_START = '2026-09-07';
    public const DEFAULT_SEMESTER_END = '2027-01-22';

    public function __construct(
        private readonly AnalitikService $analitikService,
        private readonly AiServiceClient $aiServiceClient,
    ) {
    }

    /**
     * Menampilkan dashboard analitik pemanfaatan ruang untuk Admin.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $periodeParam = (string) $request->query('periode', 'semester');
        if (! in_array($periodeParam, ['hari_ini', '7_hari', 'semester', 'kustom'], true)) {
            $periodeParam = 'semester';
        }

        if ($periodeParam === 'kustom') {
            $validator = Validator::make(
                $request->query(),
                [
                    'tanggal_mulai' => ['required', 'date'],
                    'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
                ],
                [
                    'tanggal_mulai.required' => 'Tanggal mulai wajib diisi untuk rentang kustom.',
                    'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
                    'tanggal_selesai.required' => 'Tanggal selesai wajib diisi untuk rentang kustom.',
                    'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
                    'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
                ]
            );

            if ($validator->fails()) {
                return redirect()
                    ->route('admin.dashboard', ['periode' => 'semester'])
                    ->withErrors($validator)
                    ->withInput();
            }
        }

        [$tanggalMulai, $tanggalSelesai, $labelPeriode] = $this->resolvePeriode(
            $periodeParam,
            $request->query('tanggal_mulai'),
            $request->query('tanggal_selesai')
        );

        $ringkasan = $this->analitikService->ringkasanStatus($tanggalMulai, $tanggalSelesai);
        $utilisasiRuangan = $this->analitikService->utilisasiPerRuang($tanggalMulai, $tanggalSelesai);
        $terakhirKomputasi = $this->analitikService->tanggalKomputasiTerakhir();

        $rooms = Room::orderBy('id')->get(['id', 'nama_ruangan', 'lokasi', 'kapasitas', 'status']);
        $roomsById = $rooms->keyBy('id');

        // Satu query agregasi ringan untuk matriks jalur waktu & episode di luar jadwal (tanpa N+1).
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

        $matriksJalurWaktu = $this->buildTimelineMatrix($rooms, $hasilPeriode);
        $episodeLuarJadwal = $this->buildOutOfScheduleEpisodes($hasilPeriode, $roomsById);
        $insight = $this->buildDeterministicInsight(
            $ringkasan,
            $utilisasiRuangan,
            $episodeLuarJadwal,
            $tanggalMulai,
            $tanggalSelesai
        );

        $persenSesuaiJadwal = $ringkasan['total_sesi'] > 0
            ? round(($ringkasan['sesuai_jadwal'] * 100) / $ringkasan['total_sesi'], 1)
            : 0.0;
        $persenKosongTerjadwal = $ringkasan['total_sesi'] > 0
            ? round(($ringkasan['kosong_meski_terjadwal'] * 100) / $ringkasan['total_sesi'], 1)
            : 0.0;

        return view('admin.dashboard', [
            'periodeAktif' => $periodeParam,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'labelPeriode' => $labelPeriode,
            'ringkasan' => $ringkasan,
            'persenSesuaiJadwal' => $persenSesuaiJadwal,
            'persenKosongTerjadwal' => $persenKosongTerjadwal,
            'utilisasiRuangan' => $utilisasiRuangan->values(),
            'matriksTanggal' => $matriksJalurWaktu['dates'],
            'matriksBaris' => $matriksJalurWaktu['rows'],
            'episodeLuarJadwal' => $episodeLuarJadwal,
            'insight' => $insight,
            'terakhirKomputasi' => $terakhirKomputasi,
            'hasData' => $ringkasan['total_sesi'] > 0,
        ]);
    }

    /**
     * Memicu klasifikasi ulang melalui FastAPI AI Service untuk periode aktif.
     */
    public function klasifikasiUlang(Request $request): RedirectResponse
    {
        $periodeParam = (string) $request->input('periode', 'semester');
        if (! in_array($periodeParam, ['hari_ini', '7_hari', 'semester', 'kustom'], true)) {
            $periodeParam = 'semester';
        }

        if ($periodeParam === 'kustom') {
            $request->validate(
                [
                    'tanggal_mulai' => ['required', 'date'],
                    'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
                ],
                [
                    'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
                    'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
                    'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
                    'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
                    'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
                ]
            );
        }

        [$tanggalMulai, $tanggalSelesai] = $this->resolvePeriode(
            $periodeParam,
            $request->input('tanggal_mulai'),
            $request->input('tanggal_selesai')
        );

        $redirectParams = ['periode' => $periodeParam];
        if ($periodeParam === 'kustom') {
            $redirectParams['tanggal_mulai'] = $tanggalMulai;
            $redirectParams['tanggal_selesai'] = $tanggalSelesai;
        }

        $hasil = $this->aiServiceClient->classify($tanggalMulai, $tanggalSelesai);

        if ($hasil['sukses']) {
            $jumlah = $hasil['data']['total_terklasifikasi']
                ?? $hasil['data']['jumlah_hasil']
                ?? $hasil['data']['total_results']
                ?? null;

            $pesanSukses = $jumlah !== null
                ? "Klasifikasi ulang berhasil untuk {$tanggalMulai} s.d. {$tanggalSelesai} ({$jumlah} hasil diproses)."
                : "Klasifikasi ulang berhasil dijalankan untuk periode {$tanggalMulai} s.d. {$tanggalSelesai}.";

            return redirect()
                ->route('admin.dashboard', $redirectParams)
                ->with('status', $pesanSukses);
        }

        return redirect()
            ->route('admin.dashboard', $redirectParams)
            ->with('ai_warning', $hasil['pesan'])
            ->with('status_type', 'error');
    }

    /**
     * Menentukan rentang tanggal efektif dan label periode berdasarkan pilihan filter.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function resolvePeriode(string $periode, ?string $customStart, ?string $customEnd): array
    {
        $today = Carbon::today();

        if ($periode === 'hari_ini') {
            $date = $today->toDateString();

            return [$date, $date, 'Hari Ini (' . $today->translatedFormat('d M Y') . ')'];
        }

        if ($periode === '7_hari') {
            $start = $today->copy()->subDays(6);

            return [
                $start->toDateString(),
                $today->toDateString(),
                '7 Hari Terakhir (' . $start->translatedFormat('d M') . ' – ' . $today->translatedFormat('d M Y') . ')',
            ];
        }

        if ($periode === 'kustom' && $customStart && $customEnd) {
            $start = Carbon::parse($customStart);
            $end = Carbon::parse($customEnd);

            return [
                $start->toDateString(),
                $end->toDateString(),
                'Rentang Kustom (' . $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y') . ')',
            ];
        }

        // Default: semester berjalan, atau otomatis mengikuti rentang data DB jika berada di luar semester default.
        $hasDefaultSemesterData = DB::table('classification_results')
            ->whereBetween('tanggal', [self::DEFAULT_SEMESTER_START, self::DEFAULT_SEMESTER_END])
            ->exists();

        if (! $hasDefaultSemesterData) {
            $range = DB::table('classification_results')
                ->selectRaw('MIN(tanggal) as min_tgl, MAX(tanggal) as max_tgl')
                ->first();

            if ($range && $range->min_tgl && $range->max_tgl) {
                $start = Carbon::parse($range->min_tgl);
                $end = Carbon::parse($range->max_tgl);

                return [
                    $start->toDateString(),
                    $end->toDateString(),
                    'Periode Data Aktif (' . $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y') . ')',
                ];
            }
        }

        return [
            self::DEFAULT_SEMESTER_START,
            self::DEFAULT_SEMESTER_END,
            'Semester Berjalan (07 Sep 2026 – 22 Jan 2027)',
        ];
    }

    /**
     * Menyusun struktur matriks jalur waktu per ruang per hari untuk CSS Grid.
     *
     * @param Collection<int, Room> $rooms
     * @param Collection<int, object> $hasilPeriode
     * @return array{dates: array<int, array{date: string, label: string, day: string}>, rows: array<int, array<string, mixed>>}
     */
    private function buildTimelineMatrix(Collection $rooms, Collection $hasilPeriode): array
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

        // Kelompokkan hasil per room_id lalu tanggal.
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
                    'sesuai_jadwal' => 0,
                    'kosong_meski_terjadwal' => 0,
                    'dipakai_di_luar_jadwal' => 0,
                ];
                foreach ($items as $row) {
                    if (isset($counts[$row->status])) {
                        $counts[$row->status]++;
                    }
                }

                // Prioritas visibilitas anomali: luar jadwal -> kosong terjadwal -> sesuai jadwal.
                if ($counts['dipakai_di_luar_jadwal'] > 0) {
                    $dominantStatus = 'dipakai_di_luar_jadwal';
                } elseif ($counts['kosong_meski_terjadwal'] > 0) {
                    $dominantStatus = 'kosong_meski_terjadwal';
                } else {
                    $dominantStatus = 'sesuai_jadwal';
                }

                $cells[$dateStr] = [
                    'status' => $dominantStatus,
                    'count' => count($items),
                    'detail' => sprintf(
                        '%s (%d sesi: %d sesuai, %d kosong, %d luar jadwal)',
                        $room->nama_ruangan,
                        count($items),
                        $counts['sesuai_jadwal'],
                        $counts['kosong_meski_terjadwal'],
                        $counts['dipakai_di_luar_jadwal']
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
    private function buildOutOfScheduleEpisodes(Collection $hasilPeriode, Collection $roomsById): array
    {
        return $hasilPeriode
            ->where('status', 'dipakai_di_luar_jadwal')
            ->sortByDesc(fn (object $row): string => $row->tanggal . ' ' . $row->waktu_mulai)
            ->values()
            ->map(function (object $row) use ($roomsById): array {
                $room = $roomsById->get($row->room_id);
                $tanggalFormatted = Carbon::parse($row->tanggal)->locale('id')->isoFormat('D MMM YYYY');

                return [
                    'room_id' => $row->room_id,
                    'nama_ruangan' => $room?->nama_ruangan ?? "Ruang #{$row->room_id}",
                    'lokasi' => $room?->lokasi,
                    'tanggal' => $row->tanggal,
                    'tanggal_label' => $tanggalFormatted,
                    'waktu_mulai' => substr((string) $row->waktu_mulai, 0, 5),
                    'waktu_selesai' => substr((string) $row->waktu_selesai, 0, 5),
                    'durasi_menit' => (int) $row->menit_terpakai,
                    'rule_id' => $row->rule_id,
                    'penjelasan' => $row->penjelasan,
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
    private function buildDeterministicInsight(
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

        $persenSesuai = round(($ringkasan['sesuai_jadwal'] * 100) / $ringkasan['total_sesi'], 1);
        $ringkasanUtama = sprintf(
            'Pada periode %s s.d. %s tercatat %d sesi: %d sesi sesuai jadwal (%.1f%%), %d sesi kosong meski terjadwal, dan %d episode dipakai di luar jadwal.',
            $tanggalMulai,
            $tanggalSelesai,
            $ringkasan['total_sesi'],
            $ringkasan['sesuai_jadwal'],
            $persenSesuai,
            $ringkasan['kosong_meski_terjadwal'],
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
}
