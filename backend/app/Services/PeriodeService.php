<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class PeriodeService
{
    public function normalize(string $periode): string
    {
        return in_array($periode, ['hari_ini', '7_hari', 'semester', 'kustom'], true)
            ? $periode
            : 'semester';
    }

    /**
     * Menentukan rentang tanggal efektif dan label periode berdasarkan pilihan filter.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public function resolve(string $periode, ?string $customStart, ?string $customEnd): array
    {
        $today = Carbon::today();

        if ($periode === 'hari_ini') {
            $date = $today->toDateString();

            return [$date, $date, 'Hari Ini (' . $today->translatedFormat('d M Y') . ')'];
        }

        if ($periode === '7_hari') {
            $start = $today->copy()->subDays(6);

            return [
                $start->toDateString(),
                $today->toDateString(),
                '7 Hari Terakhir (' . $start->translatedFormat('d M') . ' – ' . $today->translatedFormat('d M Y') . ')',
            ];
        }

        if ($periode === 'kustom' && $customStart && $customEnd) {
            $start = Carbon::parse($customStart);
            $end = Carbon::parse($customEnd);

            return [
                $start->toDateString(),
                $end->toDateString(),
                'Rentang Kustom (' . $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y') . ')',
            ];
        }

        $semesterMulai = (string) Config::get('smartspace.semester.mulai', '2026-09-07');
        $semesterSelesai = (string) Config::get('smartspace.semester.selesai', '2027-01-22');

        $hasDefaultSemesterData = DB::table('classification_results')
            ->whereBetween('tanggal', [$semesterMulai, $semesterSelesai])
            ->exists();

        if (! $hasDefaultSemesterData) {
            $range = DB::table('classification_results')
                ->selectRaw('MIN(tanggal) as min_tgl, MAX(tanggal) as max_tgl')
                ->first();

            if ($range && $range->min_tgl && $range->max_tgl) {
                $start = Carbon::parse($range->min_tgl);
                $end = Carbon::parse($range->max_tgl);

                return [
                    $start->toDateString(),
                    $end->toDateString(),
                    'Periode Data Aktif (' . $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y') . ')',
                ];
            }
        }

        $startLabel = Carbon::parse($semesterMulai)->locale('id')->translatedFormat('d M Y');
        $endLabel = Carbon::parse($semesterSelesai)->locale('id')->translatedFormat('d M Y');

        return [
            $semesterMulai,
            $semesterSelesai,
            "Semester Berjalan ({$startLabel} – {$endLabel})",
        ];
    }
}
