<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LaporanRequest;
use App\Models\Room;
use App\Services\LaporanExcelService;
use App\Services\LaporanPdfService;
use App\Services\LaporanService;
use App\Services\PeriodeService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const TIPE_XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public function index(Request $request, LaporanService $layanan, PeriodeService $periodeService): View
    {
        $ruang = Room::orderBy('nama_ruangan')->get(['id', 'nama_ruangan']);

        $periodeAktif = $periodeService->normalize((string) $request->query('periode', 'semester'));
        $tanggalMulaiQuery = $request->query('tanggal_mulai');
        $tanggalSelesaiQuery = $request->query('tanggal_selesai');

        $presetRanges = [];
        foreach (['hari_ini', '7_hari', 'semester'] as $kode) {
            [$mulai, $selesai] = $periodeService->resolve($kode, null, null);
            $presetRanges[$kode] = ['mulai' => $mulai, 'selesai' => $selesai];
        }

        $roomIdsAktif = $this->parseRoomIdsQuery($request);
        $isiAktif = $this->parseIsiQuery($request);

        $laporan = null;
        $previewError = null;

        try {
            $laporan = $layanan->susun(
                $periodeAktif,
                is_string($tanggalMulaiQuery) ? $tanggalMulaiQuery : null,
                is_string($tanggalSelesaiQuery) ? $tanggalSelesaiQuery : null,
                $roomIdsAktif,
                $isiAktif,
            );
        } catch (\Throwable $e) {
            $previewError = 'Pratinjau laporan belum dapat dimuat saat ini. Periksa rentang tanggal atau pengaturan ambang batas.';
        }

        $initialStart = $laporan['tanggal_mulai'] ?? $presetRanges['semester']['mulai'];
        $initialEnd = $laporan['tanggal_selesai'] ?? $presetRanges['semester']['selesai'];

        return view('admin.reports.index', [
            'ruang' => $ruang,
            'totalRuang' => $ruang->count(),
            'laporan' => $laporan,
            'previewError' => $previewError,
            'presetRanges' => $presetRanges,
            'initialPeriode' => $periodeAktif,
            'initialStart' => $initialStart,
            'initialEnd' => $initialEnd,
            'initialRoomIds' => $roomIdsAktif ?? [],
            'initialIsi' => $isiAktif,
        ]);
    }

    public function pratinjau(LaporanRequest $request, LaporanService $layanan): Response
    {
        $laporan = $layanan->susun(
            $request->validated('periode'),
            $request->validated('tanggal_mulai'),
            $request->validated('tanggal_selesai'),
            $request->roomIds(),
            $request->isiLaporan(),
        );

        $html = view('admin.reports._preview', ['laporan' => $laporan])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Report-Has-Data' => $laporan['ada_data'] ? '1' : '0',
        ]);
    }

    public function unduh(
        LaporanRequest $request,
        LaporanService $layanan,
        LaporanExcelService $excel,
        LaporanPdfService $pdf,
    ): Response {
        $laporan = $layanan->susun(
            $request->validated('periode'),
            $request->validated('tanggal_mulai'),
            $request->validated('tanggal_selesai'),
            $request->roomIds(),
            $request->isiLaporan(),
        );

        if (! $laporan['ada_data']) {
            throw ValidationException::withMessages([
                'periode' => 'Belum ada data hasil klasifikasi pada periode ini. Jalankan klasifikasi terlebih dahulu dari Dashboard.',
            ]);
        }

        if (($request->validated('format') ?? 'xlsx') === 'pdf') {
            $nama = $layanan->namaBerkas($laporan, 'pdf');

            return response($pdf->buat($laporan), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            ]);
        }

        $jalur = $excel->buat($laporan);

        return response()
            ->download($jalur, $layanan->namaBerkas($laporan, 'xlsx'), ['Content-Type' => self::TIPE_XLSX])
            ->deleteFileAfterSend(true);
    }

    /**
     * @return array<int, int>|null
     */
    private function parseRoomIdsQuery(Request $request): ?array
    {
        $rawIds = $request->query('room_ids');
        if (is_array($rawIds)) {
            $ids = array_values(array_unique(array_filter(
                array_map('intval', $rawIds),
                fn (int $id): bool => $id > 0
            )));

            return count($ids) > 0 ? $ids : null;
        }

        $single = $request->query('room_id');
        if (is_numeric($single) && (int) $single > 0) {
            return [(int) $single];
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function parseIsiQuery(Request $request): array
    {
        $raw = $request->query('isi');
        if (! is_array($raw)) {
            return LaporanService::SEMUA_ISI;
        }

        $valid = array_values(array_unique(array_filter(
            $raw,
            fn ($item): bool => is_string($item) && in_array($item, LaporanService::SEMUA_ISI, true)
        )));

        return count($valid) > 0 ? $valid : LaporanService::SEMUA_ISI;
    }
}
