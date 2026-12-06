<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\ScheduleChange;

class JadwalAuditService
{
    /**
     * Ambil ringkasan atribut jadwal untuk disimpan pada jejak perubahan.
     *
     * @return array<string, mixed>
     */
    public function snapshot(Schedule $schedule): array
    {
        return [
            'room_id' => $schedule->room_id,
            'hari' => $schedule->hari,
            'jam_mulai' => substr((string) $schedule->jam_mulai, 0, 5),
            'jam_selesai' => substr((string) $schedule->jam_selesai, 0, 5),
            'mata_kuliah' => $schedule->mata_kuliah,
            'kelas' => $schedule->kelas,
            'dosen' => $schedule->dosen,
            'shift' => $schedule->shift,
            'sumber' => $schedule->sumber ?? Schedule::SUMBER_SEED,
        ];
    }

    /**
     * Catat perubahan jadwal ke tabel schedule_changes.
     *
     * @param  array<string, mixed>|null  $dataSebelum
     * @param  array<string, mixed>|null  $dataSesudah
     */
    public function catat(
        string $aksi,
        ?Schedule $schedule,
        ?array $dataSebelum,
        ?array $dataSesudah,
        ?int $adminId = null,
        ?int $roomId = null
    ): ScheduleChange {
        return ScheduleChange::create([
            'schedule_id' => $schedule?->id,
            'room_id' => $roomId ?? $schedule?->room_id,
            'aksi' => $aksi,
            'data_sebelum' => $dataSebelum,
            'data_sesudah' => $dataSesudah,
            'admin_id' => $adminId,
            'created_at' => now(),
        ]);
    }
}
