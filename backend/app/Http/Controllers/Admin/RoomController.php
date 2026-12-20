<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoomRequest;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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
            ->when(in_array($status, ['tersedia', 'tidak_tersedia'], true), function ($query) use ($status): void {
                $query->where('status', $status);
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
