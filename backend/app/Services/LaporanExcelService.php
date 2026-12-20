<?php

namespace App\Services;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Menulis laporan analitik ke berkas XLSX dengan empat sheet (SS3-07).
 */
class LaporanExcelService
{
    public const SHEET_RINGKASAN = 'Ringkasan';

    public const SHEET_UTILISASI = 'Utilisasi';

    public const SHEET_SESI = 'Sesi';

    public const SHEET_LUAR_JADWAL = 'Luar Jadwal';

    /**
     * @param  array<string, mixed>  $laporan  keluaran LaporanService::susun
     * @return string jalur berkas sementara (hapus setelah dikirim)
     */
    public function buat(array $laporan): string
    {
        $dasar = tempnam(sys_get_temp_dir(), 'laporan_');
        $jalur = $dasar.'.xlsx';
        @unlink($dasar);

        $writer = new Writer();
        $writer->openToFile($jalur);

        try {
            $header = (new Style())
                ->setFontBold()
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor(Color::rgb(17, 34, 80))
                ->setShouldWrapText();
            $tebal = (new Style())->setFontBold();
            $desimal = (new Style())->setFormat('0.00');

            $writer->getCurrentSheet()->setName(self::SHEET_RINGKASAN);
            $this->tulisRingkasan($writer, $laporan, $header, $tebal);

            $writer->addNewSheetAndMakeItCurrent();
            $writer->getCurrentSheet()->setName(self::SHEET_UTILISASI);
            $this->tulisUtilisasi($writer, $laporan, $header, $desimal);

            $writer->addNewSheetAndMakeItCurrent();
            $writer->getCurrentSheet()->setName(self::SHEET_SESI);
            $this->tulisSesiKosong($writer, $laporan, $header);

            $writer->addNewSheetAndMakeItCurrent();
            $writer->getCurrentSheet()->setName(self::SHEET_LUAR_JADWAL);
            $this->tulisLuarJadwal($writer, $laporan, $header);
        } finally {
            $writer->close();
        }

        return $jalur;
    }

    /**
     * @param  array<string, mixed>  $laporan
     */
    private function tulisRingkasan(Writer $writer, array $laporan, Style $header, Style $tebal): void
    {
        $ringkasan = $laporan['ringkasan'];
        $ambang = $laporan['ambang'];

        $writer->addRow($this->barisTeks([$laporan['judul']], $tebal));
        $writer->addRow($this->barisTeks([]));

        $pasang = [
            ['Sumber data', $laporan['label_sumber']],
            ['Periode', $laporan['periode_label']],
            ['Rentang tanggal', $laporan['tanggal_mulai'].' s.d. '.$laporan['tanggal_selesai']],
            ['Ruang', $laporan['ruang_label']],
            ['Tanggal cetak', $laporan['tanggal_cetak']],
            ['Klasifikasi terakhir dihitung', $laporan['terakhir_komputasi'] ?? '-'],
        ];
        foreach ($pasang as [$kunci, $nilai]) {
            $writer->addRow($this->barisTeks([$kunci, (string) $nilai]));
        }

        $writer->addRow($this->barisTeks([]));
        $writer->addRow($this->barisTeks(['Status', 'Jumlah'], $header));
        $status = [
            ['Total sesi dan episode', $ringkasan['total_sesi']],
            ['Sesuai jadwal', $ringkasan['sesuai_jadwal']],
            ['Kosong meski terjadwal', $ringkasan['kosong_meski_terjadwal']],
            ['Dipakai di luar jadwal', $ringkasan['dipakai_di_luar_jadwal']],
        ];
        foreach ($status as [$label, $jumlah]) {
            $writer->addRow(new Row([new StringCell($label, null), Cell::fromValue((int) $jumlah)]));
        }
        $writer->addRow($this->barisTeks(['Persentase sesuai jadwal', number_format((float) $laporan['persen_sesuai'], 1, '.', '').'%']));

        $writer->addRow($this->barisTeks([]));
        $writer->addRow($this->barisTeks(['Ambang yang dipakai', ''], $header));
        $writer->addRow($this->barisTeks(['Sesi dianggap kosong bila terisi kurang dari (menit)', (string) $ambang['empty_min_occupied_minutes']]));
        $writer->addRow($this->barisTeks(['Episode luar jadwal dicatat bila minimal (menit)', (string) $ambang['outside_schedule_min_minutes']]));
        $writer->addRow($this->barisTeks(['Kategori utilisasi rendah (%)', $ambang['utilization_low_min'].'-'.$ambang['utilization_low_max']]));
        $writer->addRow($this->barisTeks(['Kategori utilisasi sedang (%)', $ambang['utilization_medium_min'].'-'.$ambang['utilization_medium_max']]));
        $writer->addRow($this->barisTeks(['Kategori utilisasi tinggi (%)', $ambang['utilization_high_min'].'-'.$ambang['utilization_high_max']]));

        $writer->addRow($this->barisTeks([]));
        $writer->addRow($this->barisTeks(['Kesimpulan analisis', ''], $header));
        if ($laporan['kesimpulan']['baris'] === []) {
            $writer->addRow($this->barisTeks(['Belum ada data pada periode ini.']));
        }
        foreach ($laporan['kesimpulan']['baris'] as $kalimat) {
            $writer->addRow($this->barisTeks([$kalimat]));
        }
        $writer->addRow($this->barisTeks(['Catatan: '.$laporan['kesimpulan']['catatan']]));
    }

    /**
     * @param  array<string, mixed>  $laporan
     */
    private function tulisUtilisasi(Writer $writer, array $laporan, Style $header, Style $desimal): void
    {
        $writer->addRow($this->barisTeks([
            'Ruangan', 'Menit terjadwal', 'Menit terpakai', 'Selisih menit', 'Utilisasi (%)',
            'Kategori', 'Rata-rata harian (%)', 'Minimum harian (%)', 'Maksimum harian (%)',
        ], $header));

        foreach ($laporan['utilisasi'] as $ruang) {
            $writer->addRow(new Row([
                new StringCell((string) $ruang['nama_ruangan'], null),
                Cell::fromValue((int) $ruang['menit_terjadwal']),
                Cell::fromValue((int) $ruang['menit_terpakai']),
                Cell::fromValue((int) $ruang['selisih_menit']),
                $this->angkaDesimal($ruang['utilisasi_pct'], $desimal),
                new StringCell($ruang['kategori'] !== null ? ucfirst((string) $ruang['kategori']) : 'Tidak ada jadwal', null),
                $this->angkaDesimal($ruang['rata_rata_harian_pct'], $desimal),
                $this->angkaDesimal($ruang['min_harian_pct'], $desimal),
                $this->angkaDesimal($ruang['max_harian_pct'], $desimal),
            ]));
        }
    }

    /**
     * @param  array<string, mixed>  $laporan
     */
    private function tulisSesiKosong(Writer $writer, array $laporan, Style $header): void
    {
        $writer->addRow($this->barisTeks([
            'Tanggal', 'Ruangan', 'Jam mulai', 'Jam selesai', 'Menit terjadwal', 'Menit terpakai', 'Aturan', 'Penjelasan',
        ], $header));

        foreach ($laporan['sesi_kosong'] as $sesi) {
            $writer->addRow(new Row([
                new StringCell($sesi['tanggal'], null),
                new StringCell($sesi['ruang'], null),
                new StringCell($sesi['mulai'], null),
                new StringCell($sesi['selesai'], null),
                Cell::fromValue($sesi['menit_terjadwal']),
                Cell::fromValue($sesi['menit_terpakai']),
                new StringCell($sesi['rule_id'], null),
                new StringCell($sesi['penjelasan'], null),
            ]));
        }
    }

    /**
     * @param  array<string, mixed>  $laporan
     */
    private function tulisLuarJadwal(Writer $writer, array $laporan, Style $header): void
    {
        $writer->addRow($this->barisTeks([
            'Tanggal', 'Ruangan', 'Jam mulai', 'Jam selesai', 'Durasi (menit)', 'Aturan', 'Penjelasan',
        ], $header));

        foreach ($laporan['episode_luar_jadwal'] as $episode) {
            $writer->addRow(new Row([
                new StringCell($episode['tanggal'], null),
                new StringCell($episode['ruang'], null),
                new StringCell($episode['mulai'], null),
                new StringCell($episode['selesai'], null),
                Cell::fromValue($episode['menit_terpakai']),
                new StringCell($episode['rule_id'], null),
                new StringCell($episode['penjelasan'], null),
            ]));
        }
    }

    /**
     * @param  array<int, string>  $nilai
     */
    private function barisTeks(array $nilai, ?Style $gaya = null): Row
    {
        return new Row(array_map(fn (string $teks): StringCell => new StringCell($teks, $gaya), $nilai));
    }

    private function angkaDesimal(mixed $nilai, Style $gaya): Cell
    {
        return $nilai === null ? new StringCell('-', null) : Cell::fromValue((float) $nilai, $gaya);
    }
}
