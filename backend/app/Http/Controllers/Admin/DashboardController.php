<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AiServiceClient;
use App\Services\AnalitikService;
use App\Support\StatusRuangan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public const DEFAULT_SEMESTER_START = '2026-09-07';
    public const DEFAULT_SEMESTER_END = '2027-01-22';

    public function __construct(
        private readonly AnalitikService $analitikService,
        private readonly AiServiceClient $aiServiceClient,
    ) {
    }

    /**
     * Menampilkan dashboard analitik pemanfaatan ruang untuk Admin.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $periodeParam = $this->normalizePeriode((string) $request->query('periode', 'semester'));

        if ($periodeParam === 'kustom') {
            $validator = $this->validasiPeriodeKustom($request->query());

            if ($validator->fails()) {
                return redirect()
                    ->route('admin.dashboard', ['periode' => 'semester'])
                    ->withErrors($validator)
                    ->withInput();
            }
        }

        [$tanggalMulai, $tanggalSelesai, $labelPeriode] = $this->resolvePeriode(
            $periodeParam,
            $request->query('tanggal_mulai'),
            $request->query('tanggal_selesai')
        );

        $data = $this->analitikService->siapkanDataDashboard($tanggalMulai, $tanggalSelesai);
        $ringkasan = $data['ringkasan'];

        $persenSesuaiJadwal = $ringkasan['total_sesi'] > 0
            ? round(($ringkasan[StatusRuangan::SESUAI_JADWAL] * 100) / $ringkasan['total_sesi'], 1)
            : 0.0;
        $persenKosongTerjadwal = $ringkasan['total_sesi'] > 0
            ? round(($ringkasan[StatusRuangan::KOSONG_MESKI_TERJADWAL] * 100) / $ringkasan['total_sesi'], 1)
            : 0.0;

        return view('admin.dashboard', [
            'periodeAktif' => $periodeParam,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'labelPeriode' => $labelPeriode,
            'ambang' => $data['ambang'],
            'ringkasan' => $ringkasan,
            'persenSesuaiJadwal' => $persenSesuaiJadwal,
            'persenKosongTerjadwal' => $persenKosongTerjadwal,
            'utilisasiRuangan' => $data['utilisasiRuangan']->values(),
            'matriksTanggal' => $data['matriksJalurWaktu']['dates'],
            'matriksBaris' => $data['matriksJalurWaktu']['rows'],
            'episodeLuarJadwal' => $data['episodeLuarJadwal'],
            'insight' => $data['insight'],
            'terakhirKomputasi' => $data['terakhirKomputasi'],
            'hasData' => $ringkasan['total_sesi'] > 0,
        ]);
    }

    /**
     * Memicu klasifikasi ulang melalui FastAPI AI Service untuk periode aktif.
     */
    public function klasifikasiUlang(Request $request): RedirectResponse
    {
        $periodeParam = $this->normalizePeriode((string) $request->input('periode', 'semester'));

        if ($periodeParam === 'kustom') {
            $this->validasiPeriodeKustom($request->all())->validate();
        }

        [$tanggalMulai, $tanggalSelesai] = $this->resolvePeriode(
            $periodeParam,
            $request->input('tanggal_mulai'),
            $request->input('tanggal_selesai')
        );

        $redirectParams = ['periode' => $periodeParam];
        if ($periodeParam === 'kustom') {
            $redirectParams['tanggal_mulai'] = $tanggalMulai;
            $redirectParams['tanggal_selesai'] = $tanggalSelesai;
        }

        $hasil = $this->aiServiceClient->classify($tanggalMulai, $tanggalSelesai);

        if ($hasil['sukses']) {
            $jumlah = $hasil['data']['jumlah_baris']
                ?? $hasil['data']['total_terklasifikasi']
                ?? $hasil['data']['jumlah_hasil']
                ?? $hasil['data']['total_results']
                ?? null;

            $pesanSukses = $jumlah !== null
                ? "Klasifikasi ulang berhasil untuk {$tanggalMulai} s.d. {$tanggalSelesai} ({$jumlah} hasil diproses)."
                : "Klasifikasi ulang berhasil dijalankan untuk periode {$tanggalMulai} s.d. {$tanggalSelesai}.";

            return redirect()
                ->route('admin.dashboard', $redirectParams)
                ->with('status', $pesanSukses);
        }

        return redirect()
            ->route('admin.dashboard', $redirectParams)
            ->with('ai_warning', $hasil['pesan'])
            ->with('status_type', 'error');
    }

    private function normalizePeriode(string $periode): string
    {
        return in_array($periode, ['hari_ini', '7_hari', 'semester', 'kustom'], true)
            ? $periode
            : 'semester';
    }

    /**
     * @param array<string, mixed> $input
     */
    private function validasiPeriodeKustom(array $input): ValidationValidator
    {
        return Validator::make(
            $input,
            [
                'tanggal_mulai' => ['required', 'date'],
                'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            ],
            [
                'tanggal_mulai.required' => 'Tanggal mulai wajib diisi untuk rentang kustom.',
                'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
                'tanggal_selesai.required' => 'Tanggal selesai wajib diisi untuk rentang kustom.',
                'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
                'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            ]
        );
    }

    /**
     * Menentukan rentang tanggal efektif dan label periode berdasarkan pilihan filter.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function resolvePeriode(string $periode, ?string $customStart, ?string $customEnd): array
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

        // Default: semester berjalan, atau otomatis mengikuti rentang data DB jika berada di luar semester default.
        $hasDefaultSemesterData = DB::table('classification_results')
            ->whereBetween('tanggal', [self::DEFAULT_SEMESTER_START, self::DEFAULT_SEMESTER_END])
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

        return [
            self::DEFAULT_SEMESTER_START,
            self::DEFAULT_SEMESTER_END,
            'Semester Berjalan (07 Sep 2026 – 22 Jan 2027)',
        ];
    }
}
