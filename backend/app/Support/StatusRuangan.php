<?php

namespace App\Support;

final class StatusRuangan
{
    public const SESUAI_JADWAL = 'sesuai_jadwal';
    public const KOSONG_MESKI_TERJADWAL = 'kosong_meski_terjadwal';
    public const DIPAKAI_DI_LUAR_JADWAL = 'dipakai_di_luar_jadwal';

    /**
     * @return array<int, string>
     */
    public static function semua(): array
    {
        return [
            self::SESUAI_JADWAL,
            self::KOSONG_MESKI_TERJADWAL,
            self::DIPAKAI_DI_LUAR_JADWAL,
        ];
    }
}
