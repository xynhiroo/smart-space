<?php

return [
    'semester' => [
        'mulai' => '2026-09-07',
        'selesai' => '2027-01-22',
    ],

    // Nilai acuan awal ambang batas — harus selaras dengan ai-service/app/generator/params.py.
    'ambang_default' => [
        'empty_min_occupied_minutes' => 20,
        'outside_schedule_min_minutes' => 30,
        'utilization_low_max' => 40,
        'utilization_medium_max' => 80,
    ],
];
