<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImporJadwalXlsxRequest;
use App\Http\Requests\Admin\ScheduleRequest;
use App\Models\Room;
use App\Models\Schedule;
use App\Services\ImporJadwalXlsxService;
use App\Services\JadwalAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ScheduleController extends Controller
{
    private const CATATAN_KLASIFIKASI = 'Hasil klasifikasi yang sudah tersimpan tidak berubah. Jalankan ulang klasifikasi dari Dashboard jika ingin memperbarui hasil analisis.';

    public function __construct(
        private readonly JadwalAuditService $auditService,
        private readonly ImporJadwalXlsxService $imporService,
    ) {}

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $roomId = $request->query('room_id');
        $hari = trim((string) $request->query('hari', ''));
        $viewParam = strtolower(trim((string) $request->query('view', 'tabel')));
        $viewMode = $viewParam === 'kalender' ? 'kalender' : 'tabel';

        $hariNormal = $hari !== '' ? Schedule::normalisasiHari($hari) : null;

        $roomsFilter = Room::orderBy('nama_ruangan')->get(['id', 'nama_ruangan', 'lokasi', 'kapasitas']);
        $roomIdFilter = ($roomId !== null && $roomId !== '' && is_numeric($roomId)) ? (int) $roomId : null;

        $selectedRoom = null;
        if ($viewMode === 'kalender') {
            $selectedRoom = $roomIdFilter !== null
                ? $roomsFilter->firstWhere('id', $roomIdFilter)
                : null;

            if ($selectedRoom === null && $roomsFilter->isNotEmpty()) {
                $selectedRoom = $roomsFilter->first();
                $roomIdFilter = $selectedRoom->id;
            }
        }

        $baseQuery = Schedule::query()
            ->select('schedules.*')
            ->join('rooms', 'rooms.id', '=', 'schedules.room_id')
            ->with('room')
            ->when($cari !== '', function ($query) use ($cari): void {
                $escaped = '%'.addcslashes($cari, '%_\\').'%';
                $query->where(function ($sub) use ($escaped): void {
                    $sub->where('schedules.mata_kuliah', 'like', $escaped)
                        ->orWhere('schedules.kelas', 'like', $escaped)
                        ->orWhere('schedules.dosen', 'like', $escaped)
                        ->orWhere('rooms.nama_ruangan', 'like', $escaped);
                });
            })
            ->when($roomIdFilter !== null, function ($query) use ($roomIdFilter): void {
                $query->where('schedules.room_id', $roomIdFilter);
            })
            ->when($hariNormal !== null, function ($query) use ($hariNormal): void {
                $query->whereIn('schedules.hari', Schedule::hariSetara($hariNormal));
            })
            ->orderBy('rooms.nama_ruangan')
            ->orderByRaw('FIELD(schedules.hari, ?, ?, ?, ?, ?)', Schedule::HARI)
            ->orderBy('schedules.jam_mulai');

        if ($viewMode === 'kalender') {
            $schedules = $selectedRoom !== null ? $baseQuery->get() : collect();
            $scheduleIds = $schedules->pluck('id')->all();
        } else {
            $schedules = $baseQuery->paginate(15)->withQueryString();
            $scheduleIds = $schedules->pluck('id')->all();
        }

        $riwayatPerubahan = $scheduleIds === []
            ? collect()
            : DB::table('schedule_changes')
                ->leftJoin('admin_accounts', 'admin_accounts.id', '=', 'schedule_changes.admin_id')
                ->whereIn('schedule_changes.schedule_id', $scheduleIds)
                ->orderByDesc('schedule_changes.created_at')
                ->get(['schedule_changes.*', 'admin_accounts.nama as admin_nama'])
                ->groupBy('schedule_id');

        $lastChangeAt = DB::table('schedule_changes')
            ->orderByDesc('created_at')
            ->value('created_at');

        $visibleDays = $hariNormal !== null ? [$hariNormal] : Schedule::HARI;

        $viewData = [
            'schedules' => $schedules,
            'cari' => $cari,
            'roomIdFilter' => $roomIdFilter,
            'hariFilter' => $hariNormal ?? '',
            'roomsFilter' => $roomsFilter,
            'hariPilihan' => Schedule::HARI,
            'riwayatPerubahan' => $riwayatPerubahan,
            'viewMode' => $viewMode,
            'selectedRoom' => $selectedRoom,
            'visibleDays' => $visibleDays,
            'lastChangeAt' => $lastChangeAt,
        ];

        if ($request->ajax()) {
            return $viewMode === 'kalender'
                ? view('admin.schedules._calendar', $viewData)
                : view('admin.schedules._table', $viewData);
        }

        return view('admin.schedules.index', $viewData);
    }

    public function create(): View
    {
        $rooms = Room::orderBy('nama_ruangan')->get();

        return view('admin.schedules.create', compact('rooms'));
    }

    public function store(ScheduleRequest $request): RedirectResponse
    {
        $schedule = Schedule::create(array_merge($request->validated(), [
            'sumber' => Schedule::SUMBER_OVERRIDE,
        ]));

        $this->auditService->catat(
            'tambah',
            $schedule,
            null,
            $this->auditService->snapshot($schedule),
            Auth::guard('admin')->id(),
        );

        return redirect()
            ->route('admin.schedules.index')
            ->with('status', 'Jadwal berhasil ditambahkan. '.self::CATATAN_KLASIFIKASI);
    }

    public function edit(Schedule $schedule): View
    {
        $rooms = Room::orderBy('nama_ruangan')->get();

        return view('admin.schedules.edit', compact('schedule', 'rooms'));
    }

    public function update(ScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $sebelum = $this->auditService->snapshot($schedule);

        $schedule->update(array_merge($request->validated(), [
            'sumber' => Schedule::SUMBER_OVERRIDE,
        ]));

        $this->auditService->catat(
            'ubah',
            $schedule,
            $sebelum,
            $this->auditService->snapshot($schedule->fresh()),
            Auth::guard('admin')->id(),
        );

        return redirect()
            ->route('admin.schedules.index')
            ->with('status', 'Jadwal berhasil diperbarui. '.self::CATATAN_KLASIFIKASI);
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        if ($reason = $schedule->getDeletionBlockReason()) {
            return redirect()
                ->route('admin.schedules.index')
                ->withErrors(['schedule' => $reason]);
        }

        $sebelum = $this->auditService->snapshot($schedule);
        $roomId = $schedule->room_id;

        $schedule->delete();

        $this->auditService->catat(
            'hapus',
            null,
            $sebelum,
            null,
            Auth::guard('admin')->id(),
            $roomId,
        );

        return redirect()
            ->route('admin.schedules.index')
            ->with('status', 'Jadwal berhasil dihapus.');
    }

    public function templateImpor(): BinaryFileResponse
    {
        $path = $this->imporService->buatTemplateXlsx();

        return response()
            ->download($path, 'template-jadwal-smartspace.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function pratinjauImpor(ImporJadwalXlsxRequest $request): RedirectResponse
    {
        try {
            $pratinjau = $this->imporService->pratinjau(
                $request->file('berkas_xlsx')->getRealPath()
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('admin.schedules.index')
                ->withErrors(['berkas_xlsx' => $e->getMessage()])
                ->with('impor_open', true);
        } catch (Throwable) {
            return redirect()
                ->route('admin.schedules.index')
                ->withErrors(['berkas_xlsx' => 'Berkas XLSX tidak dapat dibaca. Pastikan berkas tidak rusak.'])
                ->with('impor_open', true);
        }

        session()->put('impor_jadwal_pratinjau', $pratinjau);

        return redirect()
            ->route('admin.schedules.index')
            ->with('impor_open', true);
    }

    public function simpanImpor(Request $request): RedirectResponse
    {
        $pratinjau = session('impor_jadwal_pratinjau');

        if (! is_array($pratinjau) || empty($pratinjau['baris'])) {
            return redirect()
                ->route('admin.schedules.index')
                ->withErrors(['berkas_xlsx' => 'Sesi pratinjau impor tidak ditemukan. Silakan unggah ulang berkas XLSX.'])
                ->with('impor_open', true);
        }

        $timpaOverride = $request->boolean('timpa_override');
        $hasil = $this->imporService->simpan(
            $pratinjau['baris'],
            $timpaOverride,
            Auth::guard('admin')->id(),
        );

        session()->forget('impor_jadwal_pratinjau');

        $ringkasan = "Impor XLSX selesai: {$hasil['ditambahkan']} jadwal ditambahkan, {$hasil['diperbarui']} diperbarui";
        if ($hasil['dilewati_override'] > 0) {
            $ringkasan .= ", {$hasil['dilewati_override']} jadwal override dipertahankan";
        }

        return redirect()
            ->route('admin.schedules.index')
            ->with('status', "{$ringkasan}. ".self::CATATAN_KLASIFIKASI);
    }

    public function batalImpor(): RedirectResponse
    {
        session()->forget('impor_jadwal_pratinjau');

        return redirect()->route('admin.schedules.index');
    }
}
