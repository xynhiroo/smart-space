<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ThresholdUpdateRequest;
use App\Models\ThresholdSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ThresholdController extends Controller
{
    /**
     * Nilai acuan awal sistem untuk pengaturan ambang batas.
     *
     * @var array{
     *     empty_min_occupied_minutes: int,
     *     outside_schedule_min_minutes: int,
     *     utilization_low_max: int,
     *     utilization_medium_max: int
     * }
     */
    public const DEFAULT_VALUES = [
        'empty_min_occupied_minutes' => 20,
        'outside_schedule_min_minutes' => 30,
        'utilization_low_max' => 40,
        'utilization_medium_max' => 80,
    ];

    /**
     * Menampilkan form pengaturan ambang batas klasifikasi dan utilisasi.
     */
    public function index(): View
    {
        $settings = ThresholdSetting::whereIn('key', [
            'empty_min_occupied_minutes',
            'outside_schedule_min_minutes',
            'utilization_low_max',
            'utilization_medium_max',
        ])->get()->keyBy('key');

        $values = [
            'empty_min_occupied_minutes' => isset($settings['empty_min_occupied_minutes'])
                ? (int) $settings['empty_min_occupied_minutes']->value
                : self::DEFAULT_VALUES['empty_min_occupied_minutes'],
            'outside_schedule_min_minutes' => isset($settings['outside_schedule_min_minutes'])
                ? (int) $settings['outside_schedule_min_minutes']->value
                : self::DEFAULT_VALUES['outside_schedule_min_minutes'],
            'utilization_low_max' => isset($settings['utilization_low_max'])
                ? (int) $settings['utilization_low_max']->value
                : self::DEFAULT_VALUES['utilization_low_max'],
            'utilization_medium_max' => isset($settings['utilization_medium_max'])
                ? (int) $settings['utilization_medium_max']->value
                : self::DEFAULT_VALUES['utilization_medium_max'],
        ];

        $latestSetting = $settings->sortByDesc('updated_at')->first();
        $lastUpdated = $latestSetting?->updated_at;
        $lastUpdatedBy = $latestSetting?->updated_by;

        return view('admin.thresholds.index', [
            'values' => $values,
            'defaults' => self::DEFAULT_VALUES,
            'lastUpdated' => $lastUpdated,
            'lastUpdatedBy' => $lastUpdatedBy,
        ]);
    }

    /**
     * Memvalidasi dan memperbarui pengaturan ambang batas tanpa mengubah data historis classification_results.
     */
    public function update(ThresholdUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $emptyMin = (int) $validated['empty_min_occupied_minutes'];
        $outsideMin = (int) $validated['outside_schedule_min_minutes'];
        $lowMax = (int) $validated['utilization_low_max'];
        $mediumMax = (int) $validated['utilization_medium_max'];

        $admin = $request->user('admin');
        $updatedBy = $admin ? trim("{$admin->nama} ({$admin->email})") : null;

        DB::transaction(function () use ($emptyMin, $outsideMin, $lowMax, $mediumMax, $updatedBy): void {
            $pairs = [
                'empty_min_occupied_minutes' => [
                    'value' => (string) $emptyMin,
                    'keterangan' => 'Durasi terisi minimum selama jam terjadwal agar sesi tidak dianggap kosong (menit)',
                ],
                'outside_schedule_min_minutes' => [
                    'value' => (string) $outsideMin,
                    'keterangan' => 'Durasi minimum episode pemakaian di luar jadwal agar ditandai untuk ditinjau (menit)',
                ],
                'utilization_low_min' => [
                    'value' => '0',
                    'keterangan' => 'Batas minimum persentase utilisasi kategori rendah (%)',
                ],
                'utilization_low_max' => [
                    'value' => (string) $lowMax,
                    'keterangan' => 'Batas maksimum persentase utilisasi kategori rendah (%)',
                ],
                'utilization_medium_min' => [
                    'value' => (string) ($lowMax + 1),
                    'keterangan' => 'Batas minimum persentase utilisasi kategori sedang (%)',
                ],
                'utilization_medium_max' => [
                    'value' => (string) $mediumMax,
                    'keterangan' => 'Batas maksimum persentase utilisasi kategori sedang (%)',
                ],
                'utilization_high_min' => [
                    'value' => (string) ($mediumMax + 1),
                    'keterangan' => 'Batas minimum persentase utilisasi kategori tinggi (%)',
                ],
                'utilization_high_max' => [
                    'value' => '100',
                    'keterangan' => 'Batas maksimum persentase utilisasi kategori tinggi (%)',
                ],
            ];

            foreach ($pairs as $key => $payload) {
                ThresholdSetting::updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $payload['value'],
                        'keterangan' => $payload['keterangan'],
                        'updated_by' => $updatedBy,
                    ]
                );
            }
        });

        return redirect()
            ->route('admin.thresholds.index')
            ->with(
                'status',
                'Pengaturan ambang batas berhasil disimpan. Data riwayat analisis sebelumnya tidak diubah; jalankan ulang klasifikasi di Dashboard Admin jika ingin menerapkan ambang baru pada data yang ada.'
            );
    }
}
