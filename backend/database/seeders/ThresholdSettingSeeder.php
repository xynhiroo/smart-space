<?php

namespace Database\Seeders;

use App\Models\ThresholdSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;

class ThresholdSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaults = Config::get('smartspace.ambang_default');
        $lowMax = (int) $defaults['utilization_low_max'];
        $mediumMax = (int) $defaults['utilization_medium_max'];

        $settings = [
            [
                'key' => 'utilization_low_min',
                'value' => '0',
                'keterangan' => 'Batas minimum persentase utilisasi kategori rendah (%)',
            ],
            [
                'key' => 'utilization_low_max',
                'value' => (string) $lowMax,
                'keterangan' => 'Batas maksimum persentase utilisasi kategori rendah (%)',
            ],
            [
                'key' => 'utilization_medium_min',
                'value' => (string) ($lowMax + 1),
                'keterangan' => 'Batas minimum persentase utilisasi kategori sedang (%)',
            ],
            [
                'key' => 'utilization_medium_max',
                'value' => (string) $mediumMax,
                'keterangan' => 'Batas maksimum persentase utilisasi kategori sedang (%)',
            ],
            [
                'key' => 'utilization_high_min',
                'value' => (string) ($mediumMax + 1),
                'keterangan' => 'Batas minimum persentase utilisasi kategori tinggi (%)',
            ],
            [
                'key' => 'utilization_high_max',
                'value' => '100',
                'keterangan' => 'Batas maksimum persentase utilisasi kategori tinggi (%)',
            ],
            [
                'key' => 'empty_status_evaluation_timing',
                'value' => 'after_schedule_finished',
                'keterangan' => 'Kebijakan evaluasi status ruang kosong: dievaluasi setelah jam terjadwal selesai, bukan durasi toleransi awal slot',
            ],
            [
                'key' => 'empty_min_occupied_minutes',
                'value' => (string) $defaults['empty_min_occupied_minutes'],
                'keterangan' => 'Durasi terisi minimum selama jam terjadwal agar sesi tidak dianggap kosong, menit, disetujui Manajer Proyek (30 Nov 2026)',
            ],
            [
                'key' => 'outside_schedule_min_minutes',
                'value' => (string) $defaults['outside_schedule_min_minutes'],
                'keterangan' => 'Durasi minimum episode pemakaian di luar jadwal agar ditandai, menit, asumsi tim',
            ],
        ];

        foreach ($settings as $setting) {
            ThresholdSetting::firstOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'keterangan' => $setting['keterangan'],
                ]
            );
        }

        $this->command->info('Data pengaturan threshold berhasil dikonfigurasi.');
    }
}
