@php
    $schedulesMap = [];
    foreach ($schedules as $schedule) {
        $mulaiDetik = strtotime($schedule->jam_mulai);
        $selesaiDetik = strtotime($schedule->jam_selesai);
        $durasiMenit = ($mulaiDetik !== false && $selesaiDetik !== false && $selesaiDetik > $mulaiDetik)
            ? (int) round(($selesaiDetik - $mulaiDetik) / 60)
            : 0;

        $changes = ($riwayatPerubahan ?? collect())->get($schedule->id, collect());
        $changesArray = [];
        foreach ($changes->take(5) as $chg) {
            $changesArray[] = [
                'aksi' => (string) ($chg->aksi ?? ''),
                'admin_nama' => (string) ($chg->admin_nama ?? 'Admin'),
                'created_at' => (string) ($chg->created_at ?? ''),
            ];
        }

        $sumberLabel = match ($schedule->sumber) {
            \App\Models\Schedule::SUMBER_OVERRIDE => 'Dikoreksi',
            'impor_xlsx' => 'Impor XLSX',
            default => 'Seed',
        };

        $schedulesMap[$schedule->id] = [
            'id' => $schedule->id,
            'room_id' => $schedule->room_id,
            'room_name' => $schedule->room?->nama_ruangan ?? '-',
            'room_lokasi' => $schedule->room?->lokasi ?? 'Lokasi belum diisi',
            'room_kapasitas' => $schedule->room?->kapasitas ? $schedule->room->kapasitas . ' kursi' : '-',
            'hari' => $schedule->hari,
            'jam_mulai' => substr($schedule->jam_mulai, 0, 5),
            'jam_selesai' => substr($schedule->jam_selesai, 0, 5),
            'durasi_menit' => $durasiMenit,
            'mata_kuliah' => $schedule->mata_kuliah,
            'kelas' => $schedule->kelas ?? '',
            'dosen' => $schedule->dosen ?? '',
            'shift' => $schedule->shift ?? '',
            'sumber' => $schedule->sumber ?? \App\Models\Schedule::SUMBER_SEED,
            'sumber_label' => $sumberLabel,
            'is_override' => $schedule->isOverride(),
            'changes' => $changesArray,
            'update_url' => route('admin.schedules.update', $schedule),
        ];
    }
@endphp

{{-- Data jadwal aman untuk modal Detail & Ubah (ikut diperbarui saat filter/view/pagination AJAX) --}}
<script type="application/json" id="schedules-data-json">@json($schedulesMap)</script>

@foreach ($schedules as $schedule)
    <x-confirm-dialog
        :id="'delete-schedule-' . $schedule->id"
        title="Hapus Jadwal"
        :message="'Apakah Anda yakin ingin menghapus jadwal ' . $schedule->mata_kuliah . ' (' . $schedule->hari . ' ' . substr($schedule->jam_mulai, 0, 5) . '-' . substr($schedule->jam_selesai, 0, 5) . ')? Tindakan ini tidak dapat dibatalkan.'"
        type="danger"
        confirmLabel="Hapus Jadwal"
        cancelLabel="Batal"
        :action="route('admin.schedules.destroy', $schedule)"
        method="DELETE"
    />
@endforeach
