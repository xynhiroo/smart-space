<?php

namespace App\Services;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Options\PageMargin;
use OpenSpout\Writer\XLSX\Options\PageOrientation;
use OpenSpout\Writer\XLSX\Options\PageSetup;
use OpenSpout\Writer\XLSX\Writer;
use ZipArchive;

/**
 * Menulis laporan analitik ke berkas XLSX sesuai bagian Isi laporan yang dipilih (SS3-07).
 * Bila seluruh bagian dipilih (bawaan), menghasilkan tepat empat sheet:
 * Ringkasan, Utilisasi, Sesi, dan Luar Jadwal.
 */
class LaporanExcelService
{
    public const SHEET_RINGKASAN = 'Ringkasan';

    public const SHEET_UTILISASI = 'Utilisasi';

    public const SHEET_SESI = 'Sesi';

    public const SHEET_LUAR_JADWAL = 'Luar Jadwal';

    private const WARNA_INK = '112250';

    private const WARNA_PRIMARY = '3C507D';

    private const WARNA_PAPER = 'F5F0E9';

    private const WARNA_LINE = 'D9CBC2';

    private const WARNA_GOLD = 'E0C58F';

    private const WARNA_MUTED = '4E5B73';

    private const WARNA_OK_BG = 'E3F1EA';

    private const WARNA_OK_TEXT = '1E5C42';

    private const WARNA_WARN_BG = 'FBEFD5';

    private const WARNA_WARN_TEXT = '7A4F0C';

    private const WARNA_BAD_BG = 'F9E1DF';

    private const WARNA_BAD_TEXT = '8C1D18';

    private const WARNA_ZEBRA = 'FAF8F5';

    private const WARNA_SUB_HEADER = 'E8EDF5';

    /**
     * @param  array<string, mixed>  $laporan  keluaran LaporanService::susun
     * @return string jalur berkas sementara (hapus setelah dikirim)
     */
    public function buat(array $laporan): string
    {
        $dasar = tempnam(sys_get_temp_dir(), 'laporan_');
        $jalur = $dasar.'.xlsx';
        @unlink($dasar);

        $petaIsi = $laporan['peta_isi'] ?? [
            LaporanService::ISI_RINGKASAN => true,
            LaporanService::ISI_STATUS_PER_RUANG => true,
            LaporanService::ISI_LUAR_JADWAL => true,
            LaporanService::ISI_INSIGHT => true,
        ];

        $sheets = [];
        if (($petaIsi[LaporanService::ISI_RINGKASAN] ?? false) || ($petaIsi[LaporanService::ISI_INSIGHT] ?? false)) {
            $sheets[] = self::SHEET_RINGKASAN;
        }
        if ($petaIsi[LaporanService::ISI_STATUS_PER_RUANG] ?? false) {
            $sheets[] = self::SHEET_UTILISASI;
            $sheets[] = self::SHEET_SESI;
        }
        if ($petaIsi[LaporanService::ISI_LUAR_JADWAL] ?? false) {
            $sheets[] = self::SHEET_LUAR_JADWAL;
        }
        if ($sheets === []) {
            $sheets[] = self::SHEET_RINGKASAN;
        }

        $options = new Options();
        $options->DEFAULT_ROW_STYLE = (new Style())
            ->setFontName('Calibri')
            ->setFontSize(10)
            ->setFontColor(self::WARNA_INK);
        $options->setPageSetup(new PageSetup(
            pageOrientation: PageOrientation::LANDSCAPE,
            paperSize: Options\PaperSize::A4,
            fitToHeight: 0,
            fitToWidth: 1,
        ));
        $options->setPageMargin(new PageMargin(
            top: 0.5,
            right: 0.35,
            bottom: 0.5,
            left: 0.35,
            header: 0.2,
            footer: 0.2,
        ));

        $writer = new Writer($options);
        $writer->openToFile($jalur);

        $metaXml = [];

        try {
            $borderTipis = new Border(
                new BorderPart(Border::TOP, self::WARNA_LINE, Border::WIDTH_THIN),
                new BorderPart(Border::BOTTOM, self::WARNA_LINE, Border::WIDTH_THIN),
                new BorderPart(Border::LEFT, self::WARNA_LINE, Border::WIDTH_THIN),
                new BorderPart(Border::RIGHT, self::WARNA_LINE, Border::WIDTH_THIN),
            );
            $borderTotal = new Border(
                new BorderPart(Border::TOP, self::WARNA_INK, Border::WIDTH_MEDIUM),
                new BorderPart(Border::BOTTOM, self::WARNA_INK, Border::WIDTH_MEDIUM, Border::STYLE_DOUBLE),
                new BorderPart(Border::LEFT, self::WARNA_LINE, Border::WIDTH_THIN),
                new BorderPart(Border::RIGHT, self::WARNA_LINE, Border::WIDTH_THIN),
            );
            $borderSubJudul = new Border(
                new BorderPart(Border::BOTTOM, self::WARNA_GOLD, Border::WIDTH_MEDIUM),
            );

            $gaya = $this->bangunPaletGaya($borderTipis, $borderTotal, $borderSubJudul);

            foreach ($sheets as $sheetIndex => $namaSheet) {
                if ($sheetIndex > 0) {
                    $writer->addNewSheetAndMakeItCurrent();
                }
                $sheet = $writer->getCurrentSheet();
                $sheet->setName($namaSheet);

                match ($namaSheet) {
                    self::SHEET_RINGKASAN => $metaXml[$sheetIndex + 1] = $this->tulisRingkasan(
                        $writer,
                        $options,
                        $sheetIndex,
                        $laporan,
                        $gaya,
                        $petaIsi,
                    ),
                    self::SHEET_UTILISASI => $metaXml[$sheetIndex + 1] = $this->tulisUtilisasi(
                        $writer,
                        $options,
                        $sheetIndex,
                        $laporan,
                        $gaya,
                    ),
                    self::SHEET_SESI => $metaXml[$sheetIndex + 1] = $this->tulisSesiKosong(
                        $writer,
                        $options,
                        $sheetIndex,
                        $laporan,
                        $gaya,
                    ),
                    self::SHEET_LUAR_JADWAL => $metaXml[$sheetIndex + 1] = $this->tulisLuarJadwal(
                        $writer,
                        $options,
                        $sheetIndex,
                        $laporan,
                        $gaya,
                    ),
                };
            }
        } finally {
            $writer->close();
        }

        $this->terapkanAutoFilterDanPrintTitles($jalur, $metaXml, $sheets);

        return $jalur;
    }

    /**
     * @return array<string, Style>
     */
    private function bangunPaletGaya(Border $borderTipis, Border $borderTotal, Border $borderSubJudul): array
    {
        $base = fn (): Style => (new Style())
            ->setFontName('Calibri')
            ->setFontSize(10)
            ->setFontColor(self::WARNA_INK)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);

        return [
            'judulUtama' => (new Style())
                ->setFontName('Calibri')
                ->setFontSize(15)
                ->setFontBold()
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor(self::WARNA_INK)
                ->setCellAlignment(CellAlignment::LEFT)
                ->setCellVerticalAlignment(CellVerticalAlignment::CENTER),
            'subJudul' => (new Style())
                ->setFontName('Calibri')
                ->setFontSize(10)
                ->setFontColor(self::WARNA_MUTED)
                ->setBackgroundColor(self::WARNA_PAPER)
                ->setCellAlignment(CellAlignment::LEFT)
                ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
                ->setBorder($borderSubJudul),
            'seksiHeader' => (new Style())
                ->setFontName('Calibri')
                ->setFontSize(11)
                ->setFontBold()
                ->setFontColor(self::WARNA_INK)
                ->setBackgroundColor(self::WARNA_SUB_HEADER)
                ->setCellAlignment(CellAlignment::LEFT)
                ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
                ->setBorder($borderTipis),
            'headerTabel' => (new Style())
                ->setFontName('Calibri')
                ->setFontSize(10)
                ->setFontBold()
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor(self::WARNA_INK)
                ->setShouldWrapText()
                ->setCellAlignment(CellAlignment::LEFT)
                ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
                ->setBorder($borderTipis),
            'headerTabelTengah' => (new Style())
                ->setFontName('Calibri')
                ->setFontSize(10)
                ->setFontBold()
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor(self::WARNA_INK)
                ->setShouldWrapText()
                ->setCellAlignment(CellAlignment::CENTER)
                ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
                ->setBorder($borderTipis),
            'headerTabelKanan' => (new Style())
                ->setFontName('Calibri')
                ->setFontSize(10)
                ->setFontBold()
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor(self::WARNA_INK)
                ->setShouldWrapText()
                ->setCellAlignment(CellAlignment::RIGHT)
                ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
                ->setBorder($borderTipis),
            'teks' => $base()->setBorder($borderTipis)->setCellAlignment(CellAlignment::LEFT),
            'teksZebra' => $base()->setBackgroundColor(self::WARNA_ZEBRA)->setBorder($borderTipis)->setCellAlignment(CellAlignment::LEFT),
            'teksTebal' => $base()->setFontBold()->setBorder($borderTipis)->setCellAlignment(CellAlignment::LEFT),
            'teksWrap' => $base()->setShouldWrapText()->setCellVerticalAlignment(CellVerticalAlignment::TOP)->setBorder($borderTipis)->setCellAlignment(CellAlignment::LEFT),
            'teksWrapZebra' => $base()->setBackgroundColor(self::WARNA_ZEBRA)->setShouldWrapText()->setCellVerticalAlignment(CellVerticalAlignment::TOP)->setBorder($borderTipis)->setCellAlignment(CellAlignment::LEFT),
            'teksTengah' => $base()->setBorder($borderTipis)->setCellAlignment(CellAlignment::CENTER),
            'teksTengahZebra' => $base()->setBackgroundColor(self::WARNA_ZEBRA)->setBorder($borderTipis)->setCellAlignment(CellAlignment::CENTER),
            'teksTengahTop' => $base()->setCellVerticalAlignment(CellVerticalAlignment::TOP)->setBorder($borderTipis)->setCellAlignment(CellAlignment::CENTER),
            'teksTengahTopZebra' => $base()->setBackgroundColor(self::WARNA_ZEBRA)->setCellVerticalAlignment(CellVerticalAlignment::TOP)->setBorder($borderTipis)->setCellAlignment(CellAlignment::CENTER),
            'angkaInt' => $base()->setFormat('#,##0')->setBorder($borderTipis)->setCellAlignment(CellAlignment::RIGHT),
            'angkaIntZebra' => $base()->setBackgroundColor(self::WARNA_ZEBRA)->setFormat('#,##0')->setBorder($borderTipis)->setCellAlignment(CellAlignment::RIGHT),
            'angkaIntTop' => $base()->setFormat('#,##0')->setCellVerticalAlignment(CellVerticalAlignment::TOP)->setBorder($borderTipis)->setCellAlignment(CellAlignment::RIGHT),
            'angkaIntTopZebra' => $base()->setBackgroundColor(self::WARNA_ZEBRA)->setFormat('#,##0')->setCellVerticalAlignment(CellVerticalAlignment::TOP)->setBorder($borderTipis)->setCellAlignment(CellAlignment::RIGHT),
            'angkaJam' => $base()->setFormat('#,##0.0" jam"')->setBorder($borderTipis)->setCellAlignment(CellAlignment::RIGHT),
            'persenDesimal' => $base()->setFormat('0.0%')->setBorder($borderTipis)->setCellAlignment(CellAlignment::RIGHT),
            'persenUtil' => $base()->setFormat('0.00"%"')->setBorder($borderTipis)->setCellAlignment(CellAlignment::RIGHT),
            'persenUtilZebra' => $base()->setBackgroundColor(self::WARNA_ZEBRA)->setFormat('0.00"%"')->setBorder($borderTipis)->setCellAlignment(CellAlignment::RIGHT),
            'totalTeks' => $base()->setFontBold()->setBackgroundColor(self::WARNA_PAPER)->setBorder($borderTotal)->setCellAlignment(CellAlignment::LEFT),
            'totalTengah' => $base()->setFontBold()->setBackgroundColor(self::WARNA_PAPER)->setBorder($borderTotal)->setCellAlignment(CellAlignment::CENTER),
            'totalInt' => $base()->setFontBold()->setBackgroundColor(self::WARNA_PAPER)->setFormat('#,##0')->setBorder($borderTotal)->setCellAlignment(CellAlignment::RIGHT),
            'totalPersen' => $base()->setFontBold()->setBackgroundColor(self::WARNA_PAPER)->setFormat('0.0%')->setBorder($borderTotal)->setCellAlignment(CellAlignment::RIGHT),
            'totalPersenUtil' => $base()->setFontBold()->setBackgroundColor(self::WARNA_PAPER)->setFormat('0.00"%"')->setBorder($borderTotal)->setCellAlignment(CellAlignment::RIGHT),
            'badgeOk' => $base()->setFontBold()->setFontColor(self::WARNA_OK_TEXT)->setBackgroundColor(self::WARNA_OK_BG)->setBorder($borderTipis)->setCellAlignment(CellAlignment::CENTER),
            'badgeWarn' => $base()->setFontBold()->setFontColor(self::WARNA_WARN_TEXT)->setBackgroundColor(self::WARNA_WARN_BG)->setBorder($borderTipis)->setCellAlignment(CellAlignment::CENTER),
            'badgeBad' => $base()->setFontBold()->setFontColor(self::WARNA_BAD_TEXT)->setBackgroundColor(self::WARNA_BAD_BG)->setBorder($borderTipis)->setCellAlignment(CellAlignment::CENTER),
            'badgeNetral' => $base()->setFontColor(self::WARNA_MUTED)->setBackgroundColor(self::WARNA_PAPER)->setBorder($borderTipis)->setCellAlignment(CellAlignment::CENTER),
            'catatan' => (new Style())
                ->setFontName('Calibri')
                ->setFontSize(9.5)
                ->setFontItalic()
                ->setFontColor(self::WARNA_MUTED)
                ->setBackgroundColor(self::WARNA_PAPER)
                ->setShouldWrapText()
                ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
                ->setBorder($borderTipis),
            'paragraf' => (new Style())
                ->setFontName('Calibri')
                ->setFontSize(10)
                ->setFontColor(self::WARNA_INK)
                ->setShouldWrapText()
                ->setCellVerticalAlignment(CellVerticalAlignment::TOP)
                ->setBorder($borderTipis),
            'kosong' => (new Style())
                ->setFontName('Calibri')
                ->setFontSize(10),
        ];
    }

    /**
     * @param  array<string, mixed>  $laporan
     * @param  array<string, Style>  $gaya
     * @param  array<string, bool>  $petaIsi
     * @return array<string, mixed>
     */
    private function tulisRingkasan(
        Writer $writer,
        Options $options,
        int $sheetIndex,
        array $laporan,
        array $gaya,
        array $petaIsi,
    ): array {
        $sheet = $writer->getCurrentSheet();
        $sheet->setColumnWidth(38, 1);
        $sheet->setColumnWidth(16, 2);
        $sheet->setColumnWidth(16, 3);
        $sheet->setColumnWidth(20, 4);
        $sheet->setColumnWidth(50, 5);

        $ringkasan = $laporan['ringkasan'];
        $ambang = $laporan['ambang'];
        $row = 0;

        // Baris 1: Judul Utama (di-merge A1:E1)
        $row++;
        $writer->addRow($this->barisMerge(5, $laporan['judul'], $gaya['judulUtama'], 34));
        $options->mergeCells(0, $row, 4, $row, $sheetIndex);

        // Baris 2: Subjudul periode & sumber
        $row++;
        $periodeBersih = str_replace(['—', '–'], '-', (string) $laporan['periode_label']);
        $subjudul = "{$laporan['label_sumber']}  |  {$periodeBersih}  |  {$laporan['ruang_label']}";
        $writer->addRow($this->barisMerge(5, $subjudul, $gaya['subJudul'], 22));
        $options->mergeCells(0, $row, 4, $row, $sheetIndex);

        // Spasi
        $row++;
        $writer->addRow((new Row([]))->setHeight(10));

        // Seksi: Informasi Laporan
        $row++;
        $writer->addRow($this->barisMerge(5, 'Informasi Laporan', $gaya['seksiHeader'], 24));
        $options->mergeCells(0, $row, 4, $row, $sheetIndex);

        $infoPasang = [
            ['Sumber data', (string) $laporan['label_sumber']],
            ['Periode', str_replace(['—', '–'], '-', (string) $laporan['periode_label'])],
            ['Rentang tanggal', $laporan['tanggal_mulai'].' s.d. '.$laporan['tanggal_selesai']],
            ['Cakupan ruang', (string) $laporan['ruang_label']],
            ['Tanggal cetak', (string) $laporan['tanggal_cetak']],
            ['Klasifikasi terakhir dihitung', (string) ($laporan['terakhir_komputasi'] ?? '-')],
        ];
        foreach ($infoPasang as $idx => [$kunci, $nilai]) {
            $row++;
            $styleNilai = $idx % 2 === 1 ? $gaya['teksZebra'] : $gaya['teks'];
            $cells = [
                new StringCell($kunci, $idx % 2 === 1 ? $gaya['teksZebra'] : $gaya['teksTebal']),
                new StringCell($nilai, $styleNilai),
                new StringCell('', $styleNilai),
                new StringCell('', $styleNilai),
                new StringCell('', $styleNilai),
            ];
            $writer->addRow((new Row($cells))->setHeight(20));
            $options->mergeCells(1, $row, 4, $row, $sheetIndex);
        }

        if ($petaIsi[LaporanService::ISI_RINGKASAN] ?? false) {
            // Spasi
            $row++;
            $writer->addRow((new Row([]))->setHeight(10));

            // Seksi: Status Sesi dan Episode
            $row++;
            $writer->addRow($this->barisMerge(5, 'Status Sesi dan Episode', $gaya['seksiHeader'], 24));
            $options->mergeCells(0, $row, 4, $row, $sheetIndex);

            $row++;
            $writer->addRow((new Row([
                new StringCell('Status', $gaya['headerTabel']),
                new StringCell('Aturan', $gaya['headerTabelTengah']),
                new StringCell('Jumlah', $gaya['headerTabelKanan']),
                new StringCell('Persentase dari Total (%)', $gaya['headerTabelKanan']),
                new StringCell('Keterangan', $gaya['headerTabel']),
            ]))->setHeight(26));

            $rStartStatus = $row + 1;
            $rTotalStatus = $row + 4;

            $statusBaris = [
                [
                    'Sesuai jadwal',
                    'R01',
                    (int) $ringkasan['sesuai_jadwal'],
                    $gaya['badgeOk'],
                    'Sesi terjadwal dengan durasi terisi memenuhi ambang minimum.',
                ],
                [
                    'Kosong meski terjadwal',
                    'R02',
                    (int) $ringkasan['kosong_meski_terjadwal'],
                    $gaya['badgeWarn'],
                    'Sesi terjadwal dengan durasi terisi di bawah ambang minimum.',
                ],
                [
                    'Dipakai di luar jadwal',
                    'R03',
                    (int) $ringkasan['dipakai_di_luar_jadwal'],
                    $gaya['badgeBad'],
                    'Episode terpakai tanpa jadwal resmi yang memenuhi durasi minimum.',
                ],
            ];
            foreach ($statusBaris as [$label, $kode, $jumlah, $gayaBadge, $ket]) {
                $row++;
                $writer->addRow((new Row([
                    new StringCell($label, $gaya['teks']),
                    new StringCell($kode, $gayaBadge),
                    Cell::fromValue($jumlah, $gaya['angkaInt']),
                    new FormulaCell("=IF(C{$rTotalStatus}>0,C{$row}/C{$rTotalStatus},0)", $gaya['persenDesimal']),
                    new StringCell($ket, $gaya['teks']),
                ]))->setHeight(22));
            }

            $r1 = $rStartStatus;
            $r2 = $rStartStatus + 1;
            $r3 = $rStartStatus + 2;

            $row++;
            $writer->addRow((new Row([
                new StringCell('Total sesi dan episode', $gaya['totalTeks']),
                new StringCell('-', $gaya['totalTengah']),
                new FormulaCell("=SUM(C{$r1}:C{$r3})", $gaya['totalInt']),
                new FormulaCell("=SUM(D{$r1}:D{$r3})", $gaya['totalPersen']),
                new StringCell('Sesi terjadwal (R01 + R02) + episode luar jadwal (R03)', $gaya['totalTeks']),
            ]))->setHeight(23));

            $totalTerjadwal = (int) $ringkasan['sesuai_jadwal'] + (int) $ringkasan['kosong_meski_terjadwal'];
            $totalLuar = (int) $ringkasan['dipakai_di_luar_jadwal'];
            $totalSemua = (int) $ringkasan['total_sesi'];

            $row++;
            $writer->addRow((new Row([
                new StringCell('Persentase sesuai jadwal (terhadap sesi terjadwal saja)', $gaya['teksTebal']),
                new StringCell('R01/(R01+R02)', $gaya['badgeNetral']),
                new FormulaCell("=C{$r1}+C{$r2}", $gaya['angkaInt']),
                new FormulaCell("=IF((C{$r1}+C{$r2})>0,C{$r1}/(C{$r1}+C{$r2}),0)", $gaya['persenDesimal']),
                new StringCell(
                    number_format($totalTerjadwal, 0, ',', '.').' sesi terjadwal (R01 + R02) + '.number_format($totalLuar, 0, ',', '.').' episode luar jadwal (R03) = '.number_format($totalSemua, 0, ',', '.').' total item.',
                    $gaya['teks']
                ),
            ]))->setHeight(22));

            // Seksi: Ringkasan Utilisasi
            if (isset($laporan['ringkasan_utilisasi'])) {
                $ru = $laporan['ringkasan_utilisasi'];

                $row++;
                $writer->addRow(new Row([], null, 10));

                $row++;
                $writer->addRow($this->barisMerge(5, 'Ringkasan Utilisasi', $gaya['seksiHeader'], 24));
                $options->mergeCells(0, $row, 4, $row, $sheetIndex);

                $row++;
                $writer->addRow((new Row([
                    new StringCell('Metrik', $gaya['headerTabel']),
                    new StringCell('Nilai', $gaya['headerTabelKanan']),
                    new StringCell('', $gaya['headerTabelKanan']),
                    new StringCell('', $gaya['headerTabelKanan']),
                    new StringCell('Keterangan', $gaya['headerTabel']),
                ]))->setHeight(24));
                $options->mergeCells(1, $row, 3, $row, $sheetIndex);

                $rMinTerjadwal = $row + 2;
                $rMinTerpakai = $row + 3;

                $utilBaris = [
                    ['Jumlah ruangan terpilih', Cell::fromValue((int) $ru['jumlah_ruangan'], $gaya['angkaInt']), 'Cakupan ruangan pada laporan ini.'],
                    ['Total menit terjadwal', Cell::fromValue((int) $ru['menit_terjadwal'], $gaya['angkaInt']), number_format((float) $ru['jam_terjadwal'], 1, ',', '.').' jam terjadwal resmi.'],
                    ['Total menit terpakai', Cell::fromValue((int) $ru['menit_terpakai'], $gaya['angkaInt']), number_format((float) $ru['jam_terpakai'], 1, ',', '.').' jam terpakai pada sesi terjadwal.'],
                    [
                        'Utilisasi gabungan (%)',
                        new FormulaCell("=IF(B{$rMinTerjadwal}>0,B{$rMinTerpakai}/B{$rMinTerjadwal},0)", $gaya['persenDesimal']),
                        'Rasio total menit terpakai terhadap total menit terjadwal.',
                    ],
                    [
                        'Kategori utilisasi',
                        new StringCell($ru['kategori'] !== null ? ucfirst((string) $ru['kategori']) : 'Tidak ada jadwal', $this->gayaKategori((string) ($ru['kategori'] ?? ''), $gaya)),
                        'Ditentukan dari ambang batas aktif di tabel threshold_settings.',
                    ],
                ];
                foreach ($utilBaris as [$label, $selNilai, $ket]) {
                    $row++;
                    $writer->addRow((new Row([
                        new StringCell($label, $gaya['teks']),
                        $selNilai,
                        new StringCell('', $gaya['teks']),
                        new StringCell('', $gaya['teks']),
                        new StringCell($ket, $gaya['teks']),
                    ]))->setHeight(21));
                    $options->mergeCells(1, $row, 3, $row, $sheetIndex);
                }
            }

            // Seksi: Ambang Batas
            $row++;
            $writer->addRow(new Row([], null, 10));

            $row++;
            $writer->addRow($this->barisMerge(5, 'Ambang Batas', $gaya['seksiHeader'], 24));
            $options->mergeCells(0, $row, 4, $row, $sheetIndex);

            $row++;
            $writer->addRow((new Row([
                new StringCell('Parameter', $gaya['headerTabel']),
                new StringCell('Nilai', $gaya['headerTabelKanan']),
                new StringCell('Satuan', $gaya['headerTabelTengah']),
                new StringCell('', $gaya['headerTabelTengah']),
                new StringCell('Keterangan', $gaya['headerTabel']),
            ]))->setHeight(24));
            $options->mergeCells(2, $row, 3, $row, $sheetIndex);

            $ambangBaris = [
                [
                    'Sesi dianggap kosong bila terisi kurang dari',
                    Cell::fromValue((int) $ambang['empty_min_occupied_minutes'], $gaya['angkaInt']),
                    'menit',
                    'Menentukan klasifikasi Kosong Meski Terjadwal (R02).',
                ],
                [
                    'Episode luar jadwal dicatat bila minimal',
                    Cell::fromValue((int) $ambang['outside_schedule_min_minutes'], $gaya['angkaInt']),
                    'menit',
                    'Menentukan klasifikasi Dipakai di Luar Jadwal (R03).',
                ],
                [
                    'Kategori utilisasi rendah',
                    new StringCell($ambang['utilization_low_min'].'-'.$ambang['utilization_low_max'], $gaya['badgeBad']),
                    '%',
                    'Rentang persentase utilisasi kategori Rendah.',
                ],
                [
                    'Kategori utilisasi sedang',
                    new StringCell($ambang['utilization_medium_min'].'-'.$ambang['utilization_medium_max'], $gaya['badgeWarn']),
                    '%',
                    'Rentang persentase utilisasi kategori Sedang.',
                ],
                [
                    'Kategori utilisasi tinggi',
                    new StringCell($ambang['utilization_high_min'].'-'.$ambang['utilization_high_max'], $gaya['badgeOk']),
                    '%',
                    'Rentang persentase utilisasi kategori Tinggi.',
                ],
            ];
            foreach ($ambangBaris as [$label, $selNilai, $satuan, $ket]) {
                $row++;
                $writer->addRow((new Row([
                    new StringCell($label, $gaya['teks']),
                    $selNilai,
                    new StringCell($satuan, $gaya['teksTengah']),
                    new StringCell('', $gaya['teksTengah']),
                    new StringCell($ket, $gaya['teks']),
                ]))->setHeight(21));
                $options->mergeCells(2, $row, 3, $row, $sheetIndex);
            }
        }

        // Seksi: Kesimpulan Analisis
        if ($petaIsi[LaporanService::ISI_INSIGHT] ?? false) {
            $row++;
            $writer->addRow(new Row([], null, 10));

            $row++;
            $writer->addRow($this->barisMerge(5, 'Kesimpulan Analisis', $gaya['seksiHeader'], 24));
            $options->mergeCells(0, $row, 4, $row, $sheetIndex);

            $barisKesimpulan = $laporan['kesimpulan']['baris'] ?? [];
            if ($barisKesimpulan === []) {
                $row++;
                $writer->addRow($this->barisMerge(5, 'Belum ada data pada periode ini.', $gaya['catatan'], 22));
                $options->mergeCells(0, $row, 4, $row, $sheetIndex);
            } else {
                foreach ($barisKesimpulan as $kalimat) {
                    $row++;
                    $tinggi = $this->estimasiTinggiBaris((string) $kalimat, 128);
                    $writer->addRow($this->barisMerge(5, (string) $kalimat, $gaya['paragraf'], $tinggi));
                    $options->mergeCells(0, $row, 4, $row, $sheetIndex);
                }
            }

            $row++;
            $catatanTeks = 'Catatan: '.$laporan['kesimpulan']['catatan'];
            $tinggiCatatan = $this->estimasiTinggiBaris($catatanTeks, 128);
            $writer->addRow($this->barisMerge(5, $catatanTeks, $gaya['catatan'], $tinggiCatatan));
            $options->mergeCells(0, $row, 4, $row, $sheetIndex);
        }

        return ['autoFilter' => null, 'printTitles' => null];
    }

    /**
     * @param  array<string, mixed>  $laporan
     * @param  array<string, Style>  $gaya
     * @return array<string, mixed>
     */
    private function tulisUtilisasi(
        Writer $writer,
        Options $options,
        int $sheetIndex,
        array $laporan,
        array $gaya,
    ): array {
        $sheet = $writer->getCurrentSheet();
        $widths = [24, 18, 18, 16, 16, 18, 22, 22, 22];
        foreach ($widths as $i => $w) {
            $sheet->setColumnWidth($w, $i + 1);
        }

        $sheet->setSheetView((new SheetView())->setFreezeRow(2));

        $writer->addRow((new Row([
            new StringCell('Ruangan', $gaya['headerTabel']),
            new StringCell('Menit terjadwal', $gaya['headerTabelKanan']),
            new StringCell('Menit terpakai', $gaya['headerTabelKanan']),
            new StringCell('Selisih menit', $gaya['headerTabelKanan']),
            new StringCell('Utilisasi (%)', $gaya['headerTabelKanan']),
            new StringCell('Kategori', $gaya['headerTabelTengah']),
            new StringCell('Rata-rata harian (%)', $gaya['headerTabelKanan']),
            new StringCell('Minimum harian (%)', $gaya['headerTabelKanan']),
            new StringCell('Maksimum harian (%)', $gaya['headerTabelKanan']),
        ]))->setHeight(32));

        $barisData = $laporan['utilisasi'];
        $rStart = 2;
        $rEnd = max(2, count($barisData) + 1);

        foreach ($barisData as $idx => $ruang) {
            $zebra = $idx % 2 === 1;
            $gTeks = $zebra ? $gaya['teksZebra'] : $gaya['teks'];
            $gInt = $zebra ? $gaya['angkaIntZebra'] : $gaya['angkaInt'];
            $gPct = $zebra ? $gaya['persenUtilZebra'] : $gaya['persenUtil'];
            $gTengah = $zebra ? $gaya['teksTengahZebra'] : $gaya['teksTengah'];

            $writer->addRow((new Row([
                new StringCell((string) $ruang['nama_ruangan'], $gTeks),
                Cell::fromValue((int) $ruang['menit_terjadwal'], $gInt),
                Cell::fromValue((int) $ruang['menit_terpakai'], $gInt),
                Cell::fromValue((int) $ruang['selisih_menit'], $gInt),
                $this->selPersen($ruang['utilisasi_pct'], $gPct, $gTengah),
                new StringCell(
                    $ruang['kategori'] !== null ? ucfirst((string) $ruang['kategori']) : 'Tidak ada jadwal',
                    $this->gayaKategori((string) ($ruang['kategori'] ?? ''), $gaya)
                ),
                $this->selPersen($ruang['rata_rata_harian_pct'], $gPct, $gTengah),
                $this->selPersen($ruang['min_harian_pct'], $gPct, $gTengah),
                $this->selPersen($ruang['max_harian_pct'], $gPct, $gTengah),
            ]))->setHeight(21));
        }

        $rTotal = count($barisData) + 2;
        $writer->addRow((new Row([
            new StringCell('TOTAL', $gaya['totalTeks']),
            count($barisData) > 0 ? new FormulaCell("=SUM(B{$rStart}:B{$rEnd})", $gaya['totalInt']) : Cell::fromValue(0, $gaya['totalInt']),
            count($barisData) > 0 ? new FormulaCell("=SUM(C{$rStart}:C{$rEnd})", $gaya['totalInt']) : Cell::fromValue(0, $gaya['totalInt']),
            count($barisData) > 0 ? new FormulaCell("=SUM(D{$rStart}:D{$rEnd})", $gaya['totalInt']) : Cell::fromValue(0, $gaya['totalInt']),
            new FormulaCell("=IF(B{$rTotal}>0,(C{$rTotal}*100)/B{$rTotal},0)", $gaya['totalPersenUtil']),
            new StringCell('Gabungan', $gaya['totalTengah']),
            new StringCell('-', $gaya['totalTengah']),
            new StringCell('-', $gaya['totalTengah']),
            new StringCell('-', $gaya['totalTengah']),
        ]))->setHeight(23));

        return [
            'autoFilter' => count($barisData) > 0 ? "A1:I{$rEnd}" : 'A1:I1',
            'printTitles' => '$1:$1',
        ];
    }

    /**
     * @param  array<string, mixed>  $laporan
     * @param  array<string, Style>  $gaya
     * @return array<string, mixed>
     */
    private function tulisSesiKosong(
        Writer $writer,
        Options $options,
        int $sheetIndex,
        array $laporan,
        array $gaya,
    ): array {
        $sheet = $writer->getCurrentSheet();
        $widths = [15, 18, 14, 14, 18, 17, 14, 62];
        foreach ($widths as $i => $w) {
            $sheet->setColumnWidth($w, $i + 1);
        }

        $sheet->setSheetView((new SheetView())->setFreezeRow(4));

        // Baris 1: Judul konteks
        $writer->addRow($this->barisMerge(8, 'Daftar Sesi Kosong Meski Terjadwal (Aturan R02)', $gaya['judulUtama'], 28));
        $options->mergeCells(0, 1, 7, 1, $sheetIndex);

        // Baris 2: Catatan ringkas tentang R01
        $jumlahR01 = (int) ($laporan['ringkasan']['sesuai_jadwal'] ?? 0);
        $catatan = 'Catatan: Rincian '.number_format($jumlahR01, 0, ',', '.').' sesi Sesuai Jadwal (R01) dirangkum di sheet Ringkasan agar berkas tetap ringkas.';
        $writer->addRow($this->barisMerge(8, $catatan, $gaya['subJudul'], 20));
        $options->mergeCells(0, 2, 7, 2, $sheetIndex);

        // Baris 3: Header tabel
        $writer->addRow((new Row([
            new StringCell('Tanggal', $gaya['headerTabelTengah']),
            new StringCell('Ruangan', $gaya['headerTabel']),
            new StringCell('Jam mulai', $gaya['headerTabelTengah']),
            new StringCell('Jam selesai', $gaya['headerTabelTengah']),
            new StringCell('Menit terjadwal', $gaya['headerTabelKanan']),
            new StringCell('Menit terpakai', $gaya['headerTabelKanan']),
            new StringCell('Aturan', $gaya['headerTabelTengah']),
            new StringCell('Penjelasan', $gaya['headerTabel']),
        ]))->setHeight(28));

        $barisData = $laporan['sesi_kosong'];
        foreach ($barisData as $idx => $sesi) {
            $zebra = $idx % 2 === 1;
            $penjelasan = (string) $sesi['penjelasan'];
            $tinggi = $this->estimasiTinggiBaris($penjelasan, 64);

            $writer->addRow((new Row([
                new StringCell((string) $sesi['tanggal'], $zebra ? $gaya['teksTengahTopZebra'] : $gaya['teksTengahTop']),
                new StringCell((string) $sesi['ruang'], $zebra ? $gaya['teksWrapZebra'] : $gaya['teksWrap']),
                new StringCell((string) $sesi['mulai'], $zebra ? $gaya['teksTengahTopZebra'] : $gaya['teksTengahTop']),
                new StringCell((string) $sesi['selesai'], $zebra ? $gaya['teksTengahTopZebra'] : $gaya['teksTengahTop']),
                Cell::fromValue((int) $sesi['menit_terjadwal'], $zebra ? $gaya['angkaIntTopZebra'] : $gaya['angkaIntTop']),
                Cell::fromValue((int) $sesi['menit_terpakai'], $zebra ? $gaya['angkaIntTopZebra'] : $gaya['angkaIntTop']),
                new StringCell((string) $sesi['rule_id'], $gaya['badgeWarn']),
                new StringCell($penjelasan, $zebra ? $gaya['teksWrapZebra'] : $gaya['teksWrap']),
            ]))->setHeight($tinggi));
        }

        $rEnd = max(3, count($barisData) + 3);

        return [
            'autoFilter' => count($barisData) > 0 ? "A3:H{$rEnd}" : 'A3:H3',
            'printTitles' => '$3:$3',
        ];
    }

    /**
     * @param  array<string, mixed>  $laporan
     * @param  array<string, Style>  $gaya
     * @return array<string, mixed>
     */
    private function tulisLuarJadwal(
        Writer $writer,
        Options $options,
        int $sheetIndex,
        array $laporan,
        array $gaya,
    ): array {
        $sheet = $writer->getCurrentSheet();
        $widths = [15, 18, 14, 14, 18, 14, 65];
        foreach ($widths as $i => $w) {
            $sheet->setColumnWidth($w, $i + 1);
        }

        $sheet->setSheetView((new SheetView())->setFreezeRow(4));

        // Baris 1: Judul konteks
        $writer->addRow($this->barisMerge(7, 'Daftar Pemakaian di Luar Jadwal (Aturan R03)', $gaya['judulUtama'], 28));
        $options->mergeCells(0, 1, 6, 1, $sheetIndex);

        // Baris 2: Catatan ringkas
        $ambangMenit = (int) ($laporan['ambang']['outside_schedule_min_minutes'] ?? 30);
        $catatan = "Catatan: Episode terpakai tanpa jadwal resmi dengan durasi minimal {$ambangMenit} menit.";
        $writer->addRow($this->barisMerge(7, $catatan, $gaya['subJudul'], 20));
        $options->mergeCells(0, 2, 6, 2, $sheetIndex);

        // Baris 3: Header tabel
        $writer->addRow((new Row([
            new StringCell('Tanggal', $gaya['headerTabelTengah']),
            new StringCell('Ruangan', $gaya['headerTabel']),
            new StringCell('Jam mulai', $gaya['headerTabelTengah']),
            new StringCell('Jam selesai', $gaya['headerTabelTengah']),
            new StringCell('Durasi (menit)', $gaya['headerTabelKanan']),
            new StringCell('Aturan', $gaya['headerTabelTengah']),
            new StringCell('Penjelasan', $gaya['headerTabel']),
        ]))->setHeight(28));

        $barisData = $laporan['episode_luar_jadwal'];
        foreach ($barisData as $idx => $episode) {
            $zebra = $idx % 2 === 1;
            $penjelasan = (string) $episode['penjelasan'];
            $tinggi = $this->estimasiTinggiBaris($penjelasan, 66);

            $writer->addRow((new Row([
                new StringCell((string) $episode['tanggal'], $zebra ? $gaya['teksTengahTopZebra'] : $gaya['teksTengahTop']),
                new StringCell((string) $episode['ruang'], $zebra ? $gaya['teksWrapZebra'] : $gaya['teksWrap']),
                new StringCell((string) $episode['mulai'], $zebra ? $gaya['teksTengahTopZebra'] : $gaya['teksTengahTop']),
                new StringCell((string) $episode['selesai'], $zebra ? $gaya['teksTengahTopZebra'] : $gaya['teksTengahTop']),
                Cell::fromValue((int) $episode['menit_terpakai'], $zebra ? $gaya['angkaIntTopZebra'] : $gaya['angkaIntTop']),
                new StringCell((string) $episode['rule_id'], $gaya['badgeBad']),
                new StringCell($penjelasan, $zebra ? $gaya['teksWrapZebra'] : $gaya['teksWrap']),
            ]))->setHeight($tinggi));
        }

        $rEnd = max(3, count($barisData) + 3);

        return [
            'autoFilter' => count($barisData) > 0 ? "A3:G{$rEnd}" : 'A3:G3',
            'printTitles' => '$3:$3',
        ];
    }

    /**
     * Menambahkan autoFilter & repeatRows (_xlnm.Print_Titles) langsung ke XML berkas XLSX
     * tanpa perlu menambah dependensi Composer baru.
     *
     * @param  array<int, array<string, mixed>>  $metaXml
     * @param  array<int, string>  $sheetNames
     */
    private function terapkanAutoFilterDanPrintTitles(string $jalur, array $metaXml, array $sheetNames): void
    {
        if (! class_exists(ZipArchive::class)) {
            return;
        }

        $zip = new ZipArchive();
        if ($zip->open($jalur) !== true) {
            return;
        }

        $definedNames = [];

        foreach ($metaXml as $sheetNumber => $meta) {
            $autoFilter = $meta['autoFilter'] ?? null;
            if (is_string($autoFilter) && $autoFilter !== '') {
                $sheetPath = "xl/worksheets/sheet{$sheetNumber}.xml";
                $xml = $zip->getFromName($sheetPath);
                if (is_string($xml) && ! str_contains($xml, '<autoFilter')) {
                    $tag = '<autoFilter ref="'.$autoFilter.'"/>';
                    if (str_contains($xml, '<mergeCells')) {
                        $xml = (string) preg_replace('/<mergeCells\b/', $tag.'<mergeCells', $xml, 1);
                    } elseif (str_contains($xml, '<pageMargins')) {
                        $xml = (string) preg_replace('/<pageMargins\b/', $tag.'<pageMargins', $xml, 1);
                    } else {
                        $xml = str_replace('</worksheet>', $tag.'</worksheet>', $xml);
                    }
                    $zip->addFromString($sheetPath, $xml);
                }
            }

            $printTitles = $meta['printTitles'] ?? null;
            $sheetName = $sheetNames[$sheetNumber - 1] ?? null;
            if (is_string($printTitles) && is_string($sheetName)) {
                $localSheetId = $sheetNumber - 1;
                $escapedName = str_replace("'", "''", $sheetName);
                $definedNames[] = '<definedName name="_xlnm.Print_Titles" localSheetId="'.$localSheetId.'">\''.$escapedName.'\'!'.$printTitles.'</definedName>';
            }
        }

        if ($definedNames !== []) {
            $workbookPath = 'xl/workbook.xml';
            $wbXml = $zip->getFromName($workbookPath);
            if (is_string($wbXml) && ! str_contains($wbXml, '<definedNames')) {
                $block = '<definedNames>'.implode('', $definedNames).'</definedNames>';
                $wbXml = str_replace('</workbook>', $block.'</workbook>', $wbXml);
                $zip->addFromString($workbookPath, $wbXml);
            }
        }

        $zip->close();
    }

    /**
     * @param  array<string, Style>  $gaya
     */
    private function gayaKategori(string $kategori, array $gaya): Style
    {
        return match (strtolower($kategori)) {
            'tinggi' => $gaya['badgeOk'],
            'sedang' => $gaya['badgeWarn'],
            'rendah' => $gaya['badgeBad'],
            default => $gaya['badgeNetral'],
        };
    }

    private function barisMerge(int $jumlahKolom, string $teks, Style $style, float $height): Row
    {
        $cells = [new StringCell($teks, $style)];
        for ($i = 1; $i < $jumlahKolom; $i++) {
            $cells[] = new StringCell('', $style);
        }

        return (new Row($cells))->setHeight($height);
    }

    private function selPersen(mixed $nilai, Style $gPct, Style $gKosong): Cell
    {
        return $nilai === null ? new StringCell('-', $gKosong) : Cell::fromValue((float) $nilai, $gPct);
    }

    private function estimasiTinggiBaris(string $teks, int $karakterPerBaris): float
    {
        $panjang = mb_strlen(trim($teks));
        if ($panjang <= 0) {
            return 20.0;
        }
        $baris = (int) ceil($panjang / max(20, $karakterPerBaris));

        return (float) max(22, ($baris * 14.5) + 8);
    }
}
