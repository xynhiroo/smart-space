<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ScheduleRequest;
use App\Models\Room;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    private const CATATAN_KLASIFIKASI = 'Hasil klasifikasi yang sudah tersimpan tidak berubah. Jalankan ulang klasifikasi dari Dashboard jika ingin memperbarui hasil analisis.';

    public function index(): View
    {
        $schedules = Schedule::query()
            ->select('schedules.*')
            ->join('rooms', 'rooms.id', '=', 'schedules.room_id')
            ->with('room')
            ->orderBy('rooms.nama_ruangan')
            ->orderByRaw('FIELD(schedules.hari, ?, ?, ?, ?, ?)', Schedule::HARI)
            ->orderBy('schedules.jam_mulai')
            ->paginate(15);

        return view('admin.schedules.index', compact('schedules'));
    }

    public function create(): View
    {
        $rooms = Room::orderBy('nama_ruangan')->get();

        return view('admin.schedules.create', compact('rooms'));
    }

    public function store(ScheduleRequest $request): RedirectResponse
    {
        Schedule::create($request->validated());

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
        $schedule->update($request->validated());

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

        $schedule->delete();

        return redirect()
            ->route('admin.schedules.index')
            ->with('status', 'Jadwal berhasil dihapus.');
    }
}
