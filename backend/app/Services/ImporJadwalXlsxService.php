<?php

namespace App\Services;

use App\Models\Room;
use App\Models\Schedule;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

class ImporJadwalXlsxService
{
    public const STATUS_TAMBAH = 'tambah';

    public const STATUS_PERBARUI = 'perbarui';

    public const STATUS_KONFLIK_OVERRIDE = 'konflik_override';

    public const STATUS_TIDAK_VALID = 'tidak_valid';

    private const JAM_OPERASIONAL_MULAI = '07:00';

    private const JAM_OPERASIONAL_SELESAI = '23:00';

    public function __construct(
        private readonly JadwalAuditService $auditService,
    ) {}

    /**
     * Baca dan validasi berkas XLSX untuk pratinjau tanpa menulis ke database.
     *
     * @return array{
     *     total_baris: int,
     *     jumlah_valid: int,
     *     jumlah_tambah: int,
     *     jumlah_perbarui: int,
     *     jumlah_tidak_valid: int,
     *     jumlah_konflik_override: int,
     *     baris: array<int, array<string, mixed>>
     * }
     */
    public function pratinjau(string $filePath): array
    {
        $reader = new Reader();
        $reader->open($filePath);

        $roomsByName = Room::query()
            ->get()
            ->mapWithKeys(fn (Room $room) => [strtolower(trim($room->nama_ruangan)) => $room]);

        $petaKolom = null;
        $barisHasil = [];
        $barisValidTerjadwal = [];
        $jumlahTambah = 0;
        $jumlahPerbarui = 0;
        $jumlahTidakValid = 0;
        $jumlahKonflikOverride = 0;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $nomorBaris => $row) {
                    $sel = array_map(fn ($cell) => $cell->getValue(), $row->getCells());

                    if ($this->barisKosong($sel)) {
                        continue;
                    }

                    if ($petaKolom === null) {
                        $petaKolom = $this->petakanHeader($sel);

                        continue;
                    }

                    $hasilBaris = $this->validasiBaris(
                        (int) $nomorBaris,
                        $sel,
                        $petaKolom,
                        $roomsByName,
                        $barisValidTerjadwal,
                    );

                    match ($hasilBaris['status']) {
                        self::STATUS_TAMBAH => $jumlahTambah++,
                        self::STATUS_PERBARUI => $jumlahPerbarui++,
                        self::STATUS_KONFLIK_OVERRIDE => $jumlahKonflikOverride++,
                        default => $jumlahTidakValid++,
                    };

                    if ($hasilBaris['status'] !== self::STATUS_TIDAK_VALID) {
                        $barisValidTerjadwal[] = $hasilBaris;
                    }

                    $barisHasil[] = $hasilBaris;
                }

                break; // Hanya proses lembar kerja pertama
            }
        } finally {
            $reader->close();
        }

        if ($petaKolom === null || count($barisHasil) === 0) {
            throw new InvalidArgumentException('Berkas XLSX kosong atau tidak memiliki baris data setelah header.');
        }

        return [
            'total_baris' => count($barisHasil),
            'jumlah_valid' => $jumlahTambah + $jumlahPerbarui,
            'jumlah_tambah' => $jumlahTambah,
            'jumlah_perbarui' => $jumlahPerbarui,
            'jumlah_tidak_valid' => $jumlahTidakValid,
            'jumlah_konflik_override' => $jumlahKonflikOverride,
            'baris' => $barisHasil,
        ];
    }

    /**
     * Simpan hasil pratinjau yang valid ke database secara idempoten.
     *
     * @param  array<int, array<string, mixed>>  $barisPreview
     * @return array{ditambahkan: int, diperbarui: int, dilewati_override: int}
     */
    public function simpan(array $barisPreview, bool $timpaOverride, ?int $adminId): array
    {
        $ditambahkan = 0;
        $diperbarui = 0;
        $dilewatiOverride = 0;

        DB::transaction(function () use ($barisPreview, $timpaOverride, $adminId, &$ditambahkan, &$diperbarui, &$dilewatiOverride): void {
            foreach ($barisPreview as $item) {
                $status = $item['status'] ?? self::STATUS_TIDAK_VALID;

                if ($status === self::STATUS_TIDAK_VALID) {
                    continue;
                }

                if ($status === self::STATUS_KONFLIK_OVERRIDE && ! $timpaOverride) {
                    $dilewatiOverride++;

                    continue;
                }

                $existing = Schedule::query()
                    ->where('room_id', $item['room_id'])
                    ->whereIn('hari', Schedule::hariSetara($item['hari']))
                    ->where('jam_mulai', $item['jam_mulai'].':00')
                    ->first();

                if ($existing !== null && $existing->isOverride() && ! $timpaOverride) {
                    $dilewatiOverride++;

                    continue;
                }

                $sebelum = $existing !== null ? $this->auditService->snapshot($existing) : null;

                $atribut = [
                    'room_id' => $item['room_id'],
                    'hari' => $item['hari'],
                    'jam_mulai' => $item['jam_mulai'].':00',
                    'jam_selesai' => $item['jam_selesai'].':00',
                    'mata_kuliah' => $item['mata_kuliah'],
                    'kelas' => $item['kelas'],
                    'dosen' => $item['dosen'],
                    'shift' => $item['shift'],
                    'sumber' => Schedule::SUMBER_SEED,
                ];

                if ($existing !== null) {
                    $existing->update($atribut);
                    $saved = $existing->fresh();
                    $diperbarui++;
                } else {
                    $saved = Schedule::create($atribut);
                    $ditambahkan++;
                }

                $this->auditService->catat(
                    'impor_xlsx',
                    $saved,
                    $sebelum,
                    $this->auditService->snapshot($saved),
                    $adminId,
                );
            }
        });

        return [
            'ditambahkan' => $ditambahkan,
            'diperbarui' => $diperbarui,
            'dilewati_override' => $dilewatiOverride,
        ];
    }

    /**
     * Bangkitkan berkas template XLSX contoh di direktori sementara.
     */
    public function buatTemplateXlsx(): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'template_jadwal_').'.xlsx';
        $rooms = Room::query()->orderBy('nama_ruangan')->limit(2)->pluck('nama_ruangan');
        $ruangPertama = $rooms->get(0, 'GU 702');
        $ruangKedua = $rooms->get(1, $ruangPertama);

        $writer = new Writer();
        $writer->openToFile($tempPath);

        $writer->addRow(Row::fromValues([
            'Ruangan',
            'Hari',
            'Jam Mulai',
            'Jam Selesai',
            'Mata Kuliah',
            'Kelas',
            'Dosen',
            'Shift',
        ]));

        $writer->addRow(Row::fromValues([
            $ruangPertama,
            'Senin',
            '08:00',
            '10:00',
            'Pemrograman Web',
            'IF-3A',
            'Dosen Contoh 1',
            'Pagi',
        ]));

        $writer->addRow(Row::fromValues([
            $ruangKedua,
            "Jum'at",
            '13:00',
            '15:00',
            'Basis Data Lanjut',
            'IF-3B',
            'Dosen Contoh 2',
            'Siang',
        ]));

        $writer->close();

        return $tempPath;
    }

    /**
     * @param  array<int, mixed>  $sel
     * @return array<string, int>
     */
    private function petakanHeader(array $sel): array
    {
        $peta = [];
        $alias = [
            'ruangan' => 'ruangan',
            'ruang' => 'ruangan',
            'namaruangan' => 'ruangan',
            'koderuangan' => 'ruangan',
            'hari' => 'hari',
            'jammulai' => 'jam_mulai',
            'mulai' => 'jam_mulai',
            'jamselesai' => 'jam_selesai',
            'selesai' => 'jam_selesai',
            'matakuliah' => 'mata_kuliah',
            'matkul' => 'mata_kuliah',
            'kelas' => 'kelas',
            'dosen' => 'dosen',
            'shift' => 'shift',
        ];

        foreach ($sel as $indeks => $nilai) {
            $kunci = strtolower(str_replace(['_', '-', ' '], '', trim((string) $nilai)));
            if (isset($alias[$kunci]) && ! isset($peta[$alias[$kunci]])) {
                $peta[$alias[$kunci]] = (int) $indeks;
            }
        }

        $wajib = ['ruangan', 'hari', 'jam_mulai', 'jam_selesai', 'mata_kuliah'];
        foreach ($wajib as $kolom) {
            if (! isset($peta[$kolom])) {
                throw new InvalidArgumentException(
                    'Format header XLSX tidak valid. Pastikan terdapat kolom: Ruangan, Hari, Jam Mulai, Jam Selesai, dan Mata Kuliah.'
                );
            }
        }

        return $peta;
    }

    /**
     * @param  array<int, mixed>  $sel
     * @param  array<string, int>  $petaKolom
     * @param  \Illuminate\Support\Collection<string, Room>  $roomsByName
     * @param  array<int, array<string, mixed>>  $barisValidTerjadwal
     * @return array<string, mixed>
     */
    private function validasiBaris(
        int $nomorBaris,
        array $sel,
        array $petaKolom,
        $roomsByName,
        array $barisValidTerjadwal,
    ): array {
        $ambilTeks = fn (string $kolom): string => trim((string) ($sel[$petaKolom[$kolom] ?? -1] ?? ''));

        $ruanganMentah = $ambilTeks('ruangan');
        $hariMentah = $ambilTeks('hari');
        $jamMulaiMentah = $sel[$petaKolom['jam_mulai']] ?? '';
        $jamSelesaiMentah = $sel[$petaKolom['jam_selesai']] ?? '';
        $mataKuliah = $ambilTeks('mata_kuliah');
        $kelas = isset($petaKolom['kelas']) ? $this->opsionalTeks($sel[$petaKolom['kelas']] ?? null, 50) : null;
        $dosen = isset($petaKolom['dosen']) ? $this->opsionalTeks($sel[$petaKolom['dosen']] ?? null, 100) : null;
        $shift = isset($petaKolom['shift']) ? $this->opsionalTeks($sel[$petaKolom['shift']] ?? null, 20) : null;

        $jamMulai = $this->parseJam($jamMulaiMentah);
        $jamSelesai = $this->parseJam($jamSelesaiMentah);

        $dasar = [
            'baris' => $nomorBaris,
            'room_id' => null,
            'ruangan' => $ruanganMentah,
            'hari' => $hariMentah,
            'jam_mulai' => $jamMulai ?? trim((string) $jamMulaiMentah),
            'jam_selesai' => $jamSelesai ?? trim((string) $jamSelesaiMentah),
            'mata_kuliah' => $mataKuliah,
            'kelas' => $kelas,
            'dosen' => $dosen,
            'shift' => $shift,
        ];

        $galat = [];

        $room = $ruanganMentah !== '' ? $roomsByName->get(strtolower($ruanganMentah)) : null;
        if ($ruanganMentah === '') {
            $galat[] = 'Kolom Ruangan wajib diisi';
        } elseif ($room === null) {
            $galat[] = "Ruangan '{$ruanganMentah}' tidak ditemukan di master ruangan";
        } else {
            $dasar['room_id'] = $room->id;
            $dasar['ruangan'] = $room->nama_ruangan;
        }

        $hariResmi = $hariMentah !== '' ? Schedule::normalisasiHari($hariMentah) : null;
        if ($hariMentah === '') {
            $galat[] = 'Kolom Hari wajib diisi';
        } elseif ($hariResmi === null) {
            $galat[] = "Hari '{$hariMentah}' tidak valid (gunakan Senin, Selasa, Rabu, Kamis, atau Jum'at)";
        } else {
            $dasar['hari'] = $hariResmi;
        }

        if ($jamMulai === null) {
            $galat[] = 'Format Jam Mulai tidak valid (gunakan JJ:MM atau JJ.MM)';
        }
        if ($jamSelesai === null) {
            $galat[] = 'Format Jam Selesai tidak valid (gunakan JJ:MM atau JJ.MM)';
        }

        if ($jamMulai !== null && $jamSelesai !== null) {
            if ($jamMulai >= $jamSelesai) {
                $galat[] = 'Jam Selesai harus lebih akhir dari Jam Mulai';
            }
            if ($jamMulai < self::JAM_OPERASIONAL_MULAI || $jamSelesai > self::JAM_OPERASIONAL_SELESAI) {
                $galat[] = 'Jam jadwal harus berada dalam rentang operasional 07:00–23:00';
            }
            if (! $this->kelipatanSepuluhMenit($jamMulai) || ! $this->kelipatanSepuluhMenit($jamSelesai)) {
                $galat[] = 'Jam Mulai dan Jam Selesai harus kelipatan 10 menit';
            }
            if ($jamMulai < '17:10' && $jamSelesai > '17:00') {
                $galat[] = 'Jadwal tidak boleh melewati waktu jeda kampus pukul 17.00–17.10 WIB';
            }
        }

        if ($mataKuliah === '') {
            $galat[] = 'Kolom Mata Kuliah wajib diisi';
        } elseif (mb_strlen($mataKuliah) > 255) {
            $galat[] = 'Mata Kuliah maksimal 255 karakter';
        }

        if ($galat !== []) {
            return array_merge($dasar, [
                'status' => self::STATUS_TIDAK_VALID,
                'pesan' => implode('; ', $galat).'.',
            ]);
        }

        // Cek bentrok internal antarbaris di dalam berkas XLSX yang sedang diunggah
        foreach ($barisValidTerjadwal as $terjadwal) {
            if ($terjadwal['room_id'] === $room->id && $terjadwal['hari'] === $hariResmi) {
                if ($jamMulai < $terjadwal['jam_selesai'] && $jamSelesai > $terjadwal['jam_mulai']) {
                    return array_merge($dasar, [
                        'status' => self::STATUS_TIDAK_VALID,
                        'pesan' => "Bentrok dengan baris {$terjadwal['baris']} ({$terjadwal['mata_kuliah']}, {$terjadwal['jam_mulai']}-{$terjadwal['jam_selesai']}) di dalam berkas XLSX.",
                    ]);
                }
            }
        }

        // Cek kecocokan kunci unik (room_id, hari, jam_mulai) untuk idempotensi & perlindungan override
        $existingSlot = Schedule::query()
            ->where('room_id', $room->id)
            ->whereIn('hari', Schedule::hariSetara($hariResmi))
            ->where('jam_mulai', $jamMulai.':00')
            ->first();

        // Cek bentrok tumpang tindih dengan jadwal lain di DB (kecuali slot yang sama saat pembaruan)
        $bentrokDb = Schedule::cariBentrok(
            $room->id,
            $hariResmi,
            $jamMulai,
            $jamSelesai,
            $existingSlot?->id,
        );

        if ($bentrokDb !== null) {
            $mulaiDb = substr((string) $bentrokDb->jam_mulai, 0, 5);
            $selesaiDb = substr((string) $bentrokDb->jam_selesai, 0, 5);

            return array_merge($dasar, [
                'status' => self::STATUS_TIDAK_VALID,
                'pesan' => "Bentrok dengan jadwal '{$bentrokDb->mata_kuliah}' ({$mulaiDb}-{$selesaiDb}) di database pada ruangan dan hari yang sama.",
            ]);
        }

        if ($existingSlot !== null) {
            if ($existingSlot->isOverride()) {
                return array_merge($dasar, [
                    'status' => self::STATUS_KONFLIK_OVERRIDE,
                    'pesan' => 'Slot sudah diubah manual oleh Admin (override). Centang konfirmasi jika ingin menimpa.',
                ]);
            }

            return array_merge($dasar, [
                'status' => self::STATUS_PERBARUI,
                'pesan' => 'Memperbarui jadwal bawaan pada slot yang sama.',
            ]);
        }

        return array_merge($dasar, [
            'status' => self::STATUS_TAMBAH,
            'pesan' => 'Siap ditambahkan.',
        ]);
    }

    private function parseJam(mixed $nilai): ?string
    {
        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('H:i');
        }

        if (is_int($nilai) || is_float($nilai)) {
            if ($nilai >= 0 && $nilai < 1) {
                $totalMenit = (int) round($nilai * 1440);
                $jam = intdiv($totalMenit, 60) % 24;
                $menit = $totalMenit % 60;

                return sprintf('%02d:%02d', $jam, $menit);
            }

            return null;
        }

        $teks = trim((string) $nilai);
        if ($teks === '') {
            return null;
        }

        $teks = str_replace('.', ':', $teks);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $teks, $m)) {
            $jam = (int) $m[1];
            $menit = (int) $m[2];
            if ($jam >= 0 && $jam <= 23 && $menit >= 0 && $menit <= 59) {
                return sprintf('%02d:%02d', $jam, $menit);
            }
        }

        return null;
    }

    private function kelipatanSepuluhMenit(string $jam): bool
    {
        $menit = (int) substr($jam, 3, 2);

        return $menit % 10 === 0;
    }

    private function opsionalTeks(mixed $nilai, int $maks): ?string
    {
        $teks = trim((string) ($nilai ?? ''));

        return $teks === '' ? null : mb_substr($teks, 0, $maks);
    }

    /**
     * @param  array<int, mixed>  $sel
     */
    private function barisKosong(array $sel): bool
    {
        foreach ($sel as $nilai) {
            if ($nilai !== null && trim((string) $nilai) !== '') {
                return false;
            }
        }

        return true;
    }
}
