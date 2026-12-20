<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Membuat laporan analitik PDF A4 dari tampilan admin.reports.pdf (SS3-07).
 * Tanpa sumber luar (tanpa CDN, tanpa gambar jarak jauh) supaya aman dan cepat di server dan CI.
 */
class LaporanPdfService
{
    /**
     * @param  array<string, mixed>  $laporan  keluaran LaporanService::susun
     * @return string isi berkas PDF
     */
    public function buat(array $laporan): string
    {
        $html = view('admin.reports.pdf', ['laporan' => $laporan])->render();

        $opsi = new Options();
        $opsi->set('defaultFont', 'DejaVu Sans');
        $opsi->set('isRemoteEnabled', false);
        $opsi->set('isPhpEnabled', false);

        $dompdf = new Dompdf($opsi);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $kanvas = $dompdf->getCanvas();
        $huruf = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $kanvas->page_text(
            $kanvas->get_width() - 120,
            $kanvas->get_height() - 38,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $huruf,
            8,
            [0.3, 0.3, 0.3]
        );

        return (string) $dompdf->output();
    }
}
