<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ThresholdSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'empty_min_occupied_minutes' => ['required', 'integer', 'min:10', 'max:120', 'multiple_of:10'],
                'outside_schedule_min_minutes' => ['required', 'integer', 'min:10', 'max:180', 'multiple_of:10'],
                'utilization_low_max' => ['required', 'integer', 'min:1', 'max:98'],
                'utilization_medium_max' => ['required', 'integer', 'gt:utilization_low_max', 'max:99'],
            ],
            [
                'empty_min_occupied_minutes.required' => 'Batas minimum terisi untuk sesi terjadwal wajib diisi.',
                'empty_min_occupied_minutes.integer' => 'Batas minimum terisi harus berupa bilangan bulat.',
                'empty_min_occupied_minutes.min' => 'Batas minimum terisi minimal 10 menit.',
                'empty_min_occupied_minutes.max' => 'Batas minimum terisi maksimal 120 menit.',
                'empty_min_occupied_minutes.multiple_of' => 'Batas minimum terisi harus merupakan kelipatan 10 menit.',
                'outside_schedule_min_minutes.required' => 'Durasi minimum pemakaian di luar jadwal wajib diisi.',
                'outside_schedule_min_minutes.integer' => 'Durasi minimum pemakaian di luar jadwal harus berupa bilangan bulat.',
                'outside_schedule_min_minutes.min' => 'Durasi minimum pemakaian di luar jadwal minimal 10 menit.',
                'outside_schedule_min_minutes.max' => 'Durasi minimum pemakaian di luar jadwal maksimal 180 menit.',
                'outside_schedule_min_minutes.multiple_of' => 'Durasi minimum pemakaian di luar jadwal harus merupakan kelipatan 10 menit.',
                'utilization_low_max.required' => 'Batas atas kategori utilisasi Rendah wajib diisi.',
                'utilization_low_max.integer' => 'Batas atas kategori Rendah harus berupa bilangan bulat.',
                'utilization_low_max.min' => 'Batas atas kategori Rendah minimal 1%.',
                'utilization_low_max.max' => 'Batas atas kategori Rendah maksimal 98%.',
                'utilization_medium_max.required' => 'Batas atas kategori utilisasi Sedang wajib diisi.',
                'utilization_medium_max.integer' => 'Batas atas kategori Sedang harus berupa bilangan bulat.',
                'utilization_medium_max.gt' => 'Batas atas kategori Sedang harus lebih besar dari batas atas kategori Rendah.',
                'utilization_medium_max.max' => 'Batas atas kategori Sedang maksimal 99%.',
            ]
        );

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
