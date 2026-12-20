<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LaporanRequest;
use App\Models\Room;
use App\Services\LaporanExcelService;
use App\Services\LaporanPdfService;
use App\Services\LaporanService;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const TIPE_XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public function index(): View
    {
        $ruang = Room::orderBy('nama_ruangan')->get(['id', 'nama_ruangan']);

        return view('admin.reports.index', compact('ruang'));
    }

    public function unduh(
        LaporanRequest $request,
        LaporanService $layanan,
        LaporanExcelService $excel,
        LaporanPdfService $pdf,
    ): Response {
        $roomId = $request->validated('room_id');

        $laporan = $layanan->susun(
            $request->validated('periode'),
            $request->validated('tanggal_mulai'),
            $request->validated('tanggal_selesai'),
            $roomId !== null ? (int) $roomId : null,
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
}
