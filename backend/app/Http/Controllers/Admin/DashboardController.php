<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AiServiceClient;
use App\Services\AnalitikService;
use App\Services\PeriodeService;
use App\Support\StatusRuangan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AnalitikService $analitikService,
        private readonly AiServiceClient $aiServiceClient,
        private readonly PeriodeService $periodeService,
    ) {
    }

    /**
     * Menampilkan dashboard analitik pemanfaatan ruang untuk Admin.
     */
    public function index(Request $request): View|RedirectResponse|JsonResponse
    {
        $periodeParam = $this->periodeService->normalize((string) $request->query('periode', 'semester'));

        if ($periodeParam === 'kustom') {
            $validator = $this->validasiPeriodeKustom($request->query());

            if ($validator->fails()) {
                if ($request->ajax() || $request->boolean('partial')) {
                    return response()->json([
                        'message' => $validator->errors()->first(),
                        'errors' => $validator->errors(),
                    ], 422);
                }

                return redirect()
                    ->route('admin.dashboard', ['periode' => 'semester'])
                    ->withErrors($validator)
                    ->withInput();
            }
        }

        [$tanggalMulai, $tanggalSelesai, $labelPeriode] = $this->periodeService->resolve(
            $periodeParam,
            $request->query('tanggal_mulai'),
            $request->query('tanggal_selesai')
        );

        $data = $this->analitikService->siapkanDataDashboard($tanggalMulai, $tanggalSelesai);
        $ringkasan = $data['ringkasan'];

        $totalSesiTerjadwal = (int) ($ringkasan['total_sesi_terjadwal'] ?? 0);

        $persenSesuaiJadwal = $totalSesiTerjadwal > 0
            ? round(($ringkasan[StatusRuangan::SESUAI_JADWAL] * 100) / $totalSesiTerjadwal, 1)
            : null;
        $persenKosongTerjadwal = $totalSesiTerjadwal > 0
            ? round(($ringkasan[StatusRuangan::KOSONG_MESKI_TERJADWAL] * 100) / $totalSesiTerjadwal, 1)
            : null;

        $sorotRuang = $request->query('sorot_ruang');
        $sorotMulai = $request->query('sorot_mulai');
        $sorotSelesai = $request->query('sorot_selesai');

        $viewData = [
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
            'terakhirDiperbarui' => $data['terakhirKomputasi'],
            'sorotRuang' => $sorotRuang !== null && is_numeric($sorotRuang) ? (int) $sorotRuang : null,
            'tanggalMatriks' => $request->query('tanggal_matriks'),
            'sorotMulai' => is_string($sorotMulai) && preg_match('/^\d{2}:\d{2}$/', $sorotMulai) ? $sorotMulai : null,
            'sorotSelesai' => is_string($sorotSelesai) && preg_match('/^\d{2}:\d{2}$/', $sorotSelesai) ? $sorotSelesai : null,
            'hasData' => $ringkasan['total_sesi'] > 0,
        ];

        if ($request->ajax() || $request->boolean('partial')) {
            return view('admin.partials.dashboard-analytics', $viewData);
        }

        return view('admin.dashboard', $viewData);
    }

    /**
     * Memicu klasifikasi ulang melalui FastAPI AI Service untuk periode aktif.
     */
    public function klasifikasiUlang(Request $request): RedirectResponse
    {
        $periodeParam = $this->periodeService->normalize((string) $request->input('periode', 'semester'));

        if ($periodeParam === 'kustom') {
            $this->validasiPeriodeKustom($request->all())->validate();
        }

        [$tanggalMulai, $tanggalSelesai] = $this->periodeService->resolve(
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
            $jumlah = $hasil['data']['jumlah_baris'] ?? null;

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
}
