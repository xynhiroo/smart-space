<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoomRequest;
use App\Models\Room;
use App\Services\AnalitikService;
use App\Services\PeriodeService;
use App\Support\StatusRuangan;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $status = trim((string) $request->query('status', ''));

        $rooms = Room::query()
            ->withCount('schedules')
            ->when($cari !== '', function ($query) use ($cari): void {
                $escaped = '%'.addcslashes($cari, '%_\\').'%';
                $query->where(function ($sub) use ($escaped): void {
                    $sub->where('nama_ruangan', 'like', $escaped)
                        ->orWhere('lokasi', 'like', $escaped);
                });
            })
            ->when(in_array($status, ['tersedia', 'tidak_tersedia', 'tidak tersedia'], true), function ($query) use ($status): void {
                $normalized = $status === 'tidak_tersedia' ? 'tidak tersedia' : $status;
                $query->whereIn('status', $normalized === 'tidak tersedia'
                    ? ['tidak tersedia', 'tidak_tersedia']
                    : ['tersedia']);
            })
            ->orderBy('nama_ruangan')
            ->paginate(15)
            ->withQueryString();

        $roomIds = $rooms->pluck('id')->all();

        $statistikRuangan = $roomIds === []
            ? collect()
            : DB::table('classification_results')
                ->whereIn('room_id', $roomIds)
                ->selectRaw('room_id, COUNT(*) as total_sesi, COALESCE(SUM(menit_terjadwal), 0) as total_menit_terjadwal, COALESCE(SUM(menit_terpakai), 0) as total_menit_terpakai')
                ->groupBy('room_id')
                ->get()
                ->keyBy('room_id');

        $klasifikasiTerbaru = $roomIds === []
            ? collect()
            : DB::table('classification_results')
                ->whereIn('room_id', $roomIds)
                ->orderByDesc('tanggal')
                ->orderByDesc('waktu_mulai')
                ->get(['room_id', 'tanggal', 'waktu_mulai', 'waktu_selesai', 'status', 'rule_id', 'penjelasan'])
                ->groupBy('room_id')
                ->map(fn ($items) => $items->first());

        $viewData = [
            'rooms' => $rooms,
            'cari' => $cari,
            'statusFilter' => $status,
            'statistikRuangan' => $statistikRuangan,
            'klasifikasiTerbaru' => $klasifikasiTerbaru,
        ];

        return $request->ajax()
            ? view('admin.rooms._table', $viewData)
            : view('admin.rooms.index', $viewData);
    }

    public function create(): View
    {
        return view('admin.rooms.create');
    }

    public function store(RoomRequest $request): RedirectResponse
    {
        Room::create($request->validated());

        return redirect()
            ->route('admin.rooms.index')
            ->with('status', 'Ruangan berhasil ditambahkan.');
    }

    public function edit(Room $room): View
    {
        return view('admin.rooms.edit', compact('room'));
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        $room->update($request->validated());

        return redirect()
            ->route('admin.rooms.index')
            ->with('status', 'Ruangan berhasil diperbarui.');
    }

    public function detail(
        Request $request,
        Room $room,
        AnalitikService $analitikService,
        PeriodeService $periodeService
    ): JsonResponse {
        $periodeParam = (string) $request->query('periode', 'semester');
        $periodeKey = $periodeParam === 'minggu_ini' ? 'minggu_ini' : 'semester';
        $periodeCode = $periodeKey === 'minggu_ini' ? '7_hari' : 'semester';

        [$tanggalMulai, $tanggalSelesai, $periodeLabel] = $periodeService->resolve($periodeCode, null, null);

        try {
            $batas = $analitikService->ambilAmbangBatas();
            $batasRendah = (float) $batas['batas_rendah'];
            $batasSedang = (float) $batas['batas_sedang'];
        } catch (InvalidArgumentException) {
            $batasRendah = 40.0;
            $batasSedang = 80.0;
        }

        $statusFilter = trim((string) $request->query('status', ''));
        $allowedStatuses = [
            StatusRuangan::SESUAI_JADWAL,
            StatusRuangan::KOSONG_MESKI_TERJADWAL,
            StatusRuangan::DIPAKAI_DI_LUAR_JADWAL,
        ];
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = '';
        }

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
            ->where('room_id', $room->id)
            ->whereBetween('tanggal', [$tanggalMulai, $tanggalSelesai])
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai')
            ->get();

        // Hitung utilisasi dari sesi terjadwal (schedule_id IS NOT NULL)
        $sesiTerjadwal = $hasilPeriode->whereNotNull('schedule_id');
        $totalMenitTerjadwal = (int) $sesiTerjadwal->sum('menit_terjadwal');
        $totalMenitTerpakai = (int) $sesiTerjadwal->sum('menit_terpakai');
        $jamTerjadwal = $totalMenitTerjadwal > 0 ? round($totalMenitTerjadwal / 60, 1) : 0.0;
        $jamTerpakai = $totalMenitTerjadwal > 0 ? round($totalMenitTerpakai / 60, 1) : 0.0;
        $selisihJam = $totalMenitTerjadwal > 0
            ? round(($totalMenitTerjadwal - $totalMenitTerpakai) / 60, 1)
            : null;

        $utilisasiPct = null;
        $kategori = null;
        $kategoriLabel = '-';
        if ($totalMenitTerjadwal > 0) {
            $rawPct = ($totalMenitTerpakai * 100) / $totalMenitTerjadwal;
            $utilisasiPct = round($rawPct, 1);
            $kategori = $analitikService->tentukanKategori($rawPct, $batasRendah, $batasSedang);
            $kategoriLabel = match ($kategori) {
                AnalitikService::KATEGORI_RENDAH => 'Rendah',
                AnalitikService::KATEGORI_SEDANG => 'Sedang',
                AnalitikService::KATEGORI_TINGGI => 'Tinggi',
                default => '-',
            };
        }

        $dailyStats = $sesiTerjadwal
            ->groupBy('tanggal')
            ->map(function ($daySessions) {
                $dayTerjadwal = (int) $daySessions->sum('menit_terjadwal');
                $dayTerpakai = (int) $daySessions->sum('menit_terpakai');
                if ($dayTerjadwal <= 0) {
                    return null;
                }

                return ($dayTerpakai * 100) / $dayTerjadwal;
            })
            ->filter(fn ($pct) => $pct !== null);

        $minHarianPct = $dailyStats->isNotEmpty() ? round((float) $dailyStats->min(), 1) : null;
        $maxHarianPct = $dailyStats->isNotEmpty() ? round((float) $dailyStats->max(), 1) : null;

        // Jalur waktu per hari (Senin - Jumat, 07:00 - 23:00 WIB)
        $windowStartMin = 7 * 60;
        $windowEndMin = 23 * 60;
        $windowSpan = $windowEndMin - $windowStartMin; // 960 menit
        $dayNames = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
        ];
        $timelineBuckets = array_fill_keys(array_keys($dayNames), []);

        foreach ($hasilPeriode as $row) {
            $isoDay = (int) Carbon::parse($row->tanggal)->isoWeekday();
            if (! isset($timelineBuckets[$isoDay])) {
                continue;
            }
            $startMin = $this->timeToMinutes((string) $row->waktu_mulai);
            $endMin = $this->timeToMinutes((string) $row->waktu_selesai);
            $clampedStart = max($windowStartMin, min($windowEndMin, $startMin));
            $clampedEnd = max($clampedStart, min($windowEndMin, $endMin));
            if ($clampedEnd <= $clampedStart) {
                continue;
            }

            $leftPct = round((($clampedStart - $windowStartMin) / $windowSpan) * 100, 2);
            $widthPct = round((($clampedEnd - $clampedStart) / $windowSpan) * 100, 2);

            $timelineBuckets[$isoDay][] = [
                'tanggal' => (string) $row->tanggal,
                'mulai' => substr((string) $row->waktu_mulai, 0, 5),
                'selesai' => substr((string) $row->waktu_selesai, 0, 5),
                'status' => (string) $row->status,
                'status_label' => $this->statusLabel((string) $row->status),
                'rule_id' => (string) $row->rule_id,
                'left_pct' => $leftPct,
                'width_pct' => max($widthPct, 0.8),
            ];
        }

        $timelineDays = [];
        foreach ($dayNames as $isoDay => $label) {
            $timelineDays[] = [
                'day' => $label,
                'segments' => $timelineBuckets[$isoDay],
            ];
        }

        $hasTimelineData = $hasilPeriode->isNotEmpty();

        // Riwayat sesi dengan pagination dan filter status
        $perPage = 8;
        $page = max(1, (int) $request->query('page', 1));

        $historyQuery = DB::table('classification_results as cr')
            ->leftJoin('schedules as s', 's.id', '=', 'cr.schedule_id')
            ->select(
                'cr.id',
                'cr.schedule_id',
                'cr.tanggal',
                'cr.waktu_mulai',
                'cr.waktu_selesai',
                'cr.status',
                'cr.menit_terjadwal',
                'cr.menit_terpakai',
                'cr.rule_id',
                'cr.penjelasan',
                's.mata_kuliah'
            )
            ->where('cr.room_id', $room->id)
            ->whereBetween('cr.tanggal', [$tanggalMulai, $tanggalSelesai])
            ->when($statusFilter !== '', fn ($q) => $q->where('cr.status', $statusFilter))
            ->orderByDesc('cr.tanggal')
            ->orderByDesc('cr.waktu_mulai');

        $paginator = $historyQuery->paginate($perPage, ['*'], 'page', $page);

        $sessions = collect($paginator->items())->map(function (object $row): array {
            $isOutside = $row->schedule_id === null;
            $tanggalLabel = Carbon::parse($row->tanggal)->locale('id')->isoFormat('D MMM YYYY');
            $waktuLabel = str_replace(':', '.', substr((string) $row->waktu_mulai, 0, 5))
                . '–'
                . str_replace(':', '.', substr((string) $row->waktu_selesai, 0, 5));

            return [
                'id' => (int) $row->id,
                'tanggal' => (string) $row->tanggal,
                'tanggal_label' => $tanggalLabel,
                'waktu_label' => $waktuLabel,
                'mata_kuliah' => $isOutside ? 'Di luar jadwal' : ($row->mata_kuliah ?: '-'),
                'status' => (string) $row->status,
                'status_label' => $this->statusLabel((string) $row->status),
                'menit_terpakai' => $row->menit_terpakai !== null ? (int) $row->menit_terpakai : null,
                'menit_terjadwal' => $row->menit_terjadwal !== null ? (int) $row->menit_terjadwal : null,
                'rule_id' => (string) ($row->rule_id ?: '-'),
                'penjelasan' => (string) ($row->penjelasan ?: '-'),
            ];
        })->values()->all();

        $normalizedStatus = in_array(strtolower((string) $room->status), ['tidak tersedia', 'tidak_tersedia'], true)
            ? 'tidak_tersedia'
            : 'tersedia';

        return response()->json([
            'room' => [
                'id' => $room->id,
                'nama_ruangan' => $room->nama_ruangan,
                'kapasitas' => $room->kapasitas,
                'kapasitas_label' => $room->kapasitas ? $room->kapasitas . ' orang' : '-',
                'lokasi' => $room->lokasi ?: '-',
                'status' => $normalizedStatus,
                'status_label' => $normalizedStatus === 'tersedia' ? 'Tersedia' : 'Tidak tersedia',
            ],
            'periode' => [
                'key' => $periodeKey,
                'label' => $periodeLabel,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
            ],
            'ambang' => [
                'batas_rendah' => (int) $batasRendah,
                'batas_sedang' => (int) $batasSedang,
            ],
            'utilisasi' => [
                'pct' => $utilisasiPct,
                'kategori' => $kategori,
                'kategori_label' => $kategoriLabel,
                'jam_terpakai' => $jamTerpakai,
                'jam_terjadwal' => $jamTerjadwal,
                'menit_terpakai' => $totalMenitTerpakai,
                'menit_terjadwal' => $totalMenitTerjadwal,
                'min_harian_pct' => $minHarianPct,
                'max_harian_pct' => $maxHarianPct,
                'selisih_jam' => $selisihJam,
            ],
            'timeline' => [
                'has_data' => $hasTimelineData,
                'break_left_pct' => round(((17 * 60 - $windowStartMin) / $windowSpan) * 100, 2),
                'break_width_pct' => round((10 / $windowSpan) * 100, 2),
                'days' => $timelineDays,
            ],
            'history' => [
                'filter_status' => $statusFilter,
                'items' => $sessions,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem() ?? 0,
                    'to' => $paginator->lastItem() ?? 0,
                ],
            ],
        ]);
    }

    private function timeToMinutes(string $time): int
    {
        $parts = explode(':', $time);
        $hour = isset($parts[0]) ? (int) $parts[0] : 0;
        $minute = isset($parts[1]) ? (int) $parts[1] : 0;

        return ($hour * 60) + $minute;
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            StatusRuangan::SESUAI_JADWAL => 'Sesuai jadwal',
            StatusRuangan::KOSONG_MESKI_TERJADWAL => 'Kosong meski terjadwal',
            StatusRuangan::DIPAKAI_DI_LUAR_JADWAL => 'Dipakai di luar jadwal',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($reason = $room->getDeletionBlockReason()) {
            return redirect()
                ->route('admin.rooms.index')
                ->withErrors(['room' => $reason]);
        }

        $room->delete();

        return redirect()
            ->route('admin.rooms.index')
            ->with('status', 'Ruangan berhasil dihapus.');
    }
}
