<?php

namespace App\Services;

use App\Models\CalendarException;
use App\Models\OccupancyLog;
use App\Models\Room;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menyusun status ketersediaan ruang untuk Mahasiswa (SS3-04) dari slot okupansi terkini.
 *
 * Hanya membaca occupancy_logs dan schedules. Tidak memuat identitas orang (NFR-04),
 * termasuk nama dosen.
 */
class StatusRuangService
{
    public const KOSONG = 'kosong';

    public const TERISI = 'terisi';

    public const TIDAK_ADA_DATA = 'tidak_ada_data';

    public const HARI_LIBUR = 'libur';

    public const HARI_AKHIR_PEKAN = 'akhir_pekan';

    public const HARI_UJIAN = 'ujian';

    public const HARI_KEGIATAN_KHUSUS = 'kegiatan_khusus';

    public const HARI_NORMAL = 'normal';

    public const LABEL_STATUS = [
        self::KOSONG => 'Kosong',
        self::TERISI => 'Terisi',
        self::TIDAK_ADA_DATA => 'Tidak ada data',
    ];

    // Grid waktu operasional mengikuti DATA_CONTRACT Bagian 2 (ai-service/app/waktu_operasional.py).
    private const MENIT_PER_SLOT = 10;

    private const JAM_BUKA = 7;

    private const JAM_TUTUP = 23;

    private const JAM_JEDA = 17;

    private const KUNCI_TANPA_LOKASI = '-';

    /**
     * Awal slot 10 menit yang memuat waktu sekarang, dalam zona waktu aplikasi (WIB).
     */
    public function slotTerkini(CarbonInterface $sekarang): Carbon
    {
        $waktu = Carbon::instance($sekarang)->setTimezone(config('app.timezone'));

        return $waktu->copy()->setTime(
            $waktu->hour,
            intdiv($waktu->minute, self::MENIT_PER_SLOT) * self::MENIT_PER_SLOT,
            0
        );
    }

    /**
     * Alasan sebuah slot pasti tidak punya data, atau null bila data seharusnya ada.
     */
    public function alasanTanpaData(CarbonInterface $slot): ?string
    {
        if ($slot->hour < self::JAM_BUKA || $slot->hour >= self::JAM_TUTUP) {
            return 'Di luar jam operasional (07.00-23.00).';
        }

        if ($slot->hour === self::JAM_JEDA && $slot->minute === 0) {
            return 'Jeda pencatatan pukul 17.00.';
        }

        return null;
    }

    /**
     * @return array{
     *     slot: Carbon,
     *     alasan: ?string,
     *     konteks_hari: array{tipe: string, judul: ?string, pesan: ?string, keterangan: ?string},
     *     ruang: Collection,
     *     pilihan_lokasi: Collection,
     *     ringkasan: array<string, int>,
     *     filter: array<string, ?string>
     * }
     */
    public function daftar(
        CarbonInterface $sekarang,
        ?string $cari = null,
        ?string $lokasi = null,
        ?string $status = null
    ): array {
        $waktu = Carbon::instance($sekarang)->setTimezone(config('app.timezone'));
        $slot = $this->slotTerkini($waktu);
        $alasanUmum = $this->alasanTanpaData($slot);
        $konteksHari = $this->deteksiKonteksHari($waktu);
        $tanpaJadwalRutin = in_array($konteksHari['tipe'], [self::HARI_LIBUR, self::HARI_AKHIR_PEKAN], true);

        $ruang = Room::query()
            ->when(
                $cari !== null && $cari !== '',
                fn ($kueri) => $kueri->where('nama_ruangan', 'like', '%'.addcslashes($cari, '%_\\').'%')
            )
            ->orderBy('nama_ruangan')
            ->get(['id', 'nama_ruangan', 'kapasitas', 'lokasi', 'status']);

        $okupansi = $this->okupansiSlot($ruang->pluck('id')->all(), $slot, $alasanUmum);
        $jadwal = $tanpaJadwalRutin ? collect() : $this->jadwalBerikutnya($ruang->pluck('id')->all(), $waktu);

        $semua = $ruang->map(function (Room $room) use ($okupansi, $jadwal, $alasanUmum) {
            [$statusRuang, $keterangan] = $this->tentukanStatus($room->id, $okupansi, $alasanUmum);
            $lokasiRuang = $this->lokasiNormal($room->lokasi);

            return [
                'id' => $room->id,
                'nama' => $room->nama_ruangan,
                'kapasitas' => $room->kapasitas,
                'lokasi' => $lokasiRuang['label'],
                'kunci_lokasi' => $lokasiRuang['kunci'],
                'status' => $statusRuang,
                'status_master' => $room->status,
                'label_status' => self::LABEL_STATUS[$statusRuang],
                'keterangan' => $keterangan,
                'jadwal' => $jadwal->get($room->id),
            ];
        });

        if ($lokasi !== null && $lokasi !== '') {
            $semua = $semua->where('kunci_lokasi', $lokasi);
        }

        $ringkasan = [
            self::KOSONG => $semua->where('status', self::KOSONG)->count(),
            self::TERISI => $semua->where('status', self::TERISI)->count(),
            self::TIDAK_ADA_DATA => $semua->where('status', self::TIDAK_ADA_DATA)->count(),
            'total' => $semua->count(),
        ];

        if ($status !== null && $status !== '') {
            $semua = $semua->where('status', $status);
        }

        return [
            'slot' => $slot,
            'alasan' => $alasanUmum,
            'konteks_hari' => $konteksHari,
            'ruang' => $semua->values(),
            'pilihan_lokasi' => $this->pilihanLokasi(),
            'ringkasan' => $ringkasan,
            'filter' => ['cari' => $cari, 'lokasi' => $lokasi, 'status' => $status],
        ];
    }

    /**
     * Menentukan konteks hari berdasarkan calendar_exceptions dan akhir pekan (WIB).
     *
     * Prioritas: libur > akhir_pekan > ujian/kegiatan_khusus > normal.
     *
     * @return array{tipe: string, judul: ?string, pesan: ?string, keterangan: ?string}
     */
    public function deteksiKonteksHari(CarbonInterface $sekarang): array
    {
        $waktu = Carbon::instance($sekarang)->setTimezone(config('app.timezone'));
        $tanggal = $waktu->format('Y-m-d');

        $exceptions = CalendarException::query()
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->get(['tipe', 'keterangan']);

        $libur = $exceptions->firstWhere('tipe', self::HARI_LIBUR);
        if ($libur !== null) {
            $keterangan = trim((string) $libur->keterangan);

            return [
                'tipe' => self::HARI_LIBUR,
                'judul' => 'Hari libur akademik: '.$keterangan,
                'pesan' => 'Tidak ada jadwal kuliah rutin hari ini. Informasi saja, akses atau peminjaman ruangan mengikuti ketentuan dan jam layanan PENRU/TU.',
                'keterangan' => $keterangan,
            ];
        }

        if ($waktu->isWeekend()) {
            $namaHari = $waktu->dayOfWeekIso === 6 ? 'Sabtu' : 'Minggu';

            return [
                'tipe' => self::HARI_AKHIR_PEKAN,
                'judul' => 'Akhir pekan ('.$namaHari.'): tidak ada jadwal kuliah rutin',
                'pesan' => 'Data simulasi okupansi hanya tersedia pada hari kerja (Senin sampai Jumat). Informasi saja, akses atau peminjaman ruangan mengikuti ketentuan dan jam layanan PENRU/TU.',
                'keterangan' => $namaHari,
            ];
        }

        $khusus = $exceptions->firstWhere('tipe', self::HARI_UJIAN)
            ?? $exceptions->firstWhere('tipe', self::HARI_KEGIATAN_KHUSUS);
        if ($khusus !== null) {
            $keterangan = trim((string) $khusus->keterangan);
            $judul = $khusus->tipe === self::HARI_UJIAN
                ? 'Masa ujian ('.$keterangan.')'
                : 'Kegiatan khusus ('.$keterangan.')';

            return [
                'tipe' => $khusus->tipe,
                'judul' => $judul,
                'pesan' => 'Jadwal dan kehadiran kelas dapat berbeda dari perkuliahan rutin.',
                'keterangan' => $keterangan,
            ];
        }

        return [
            'tipe' => self::HARI_NORMAL,
            'judul' => null,
            'pesan' => null,
            'keterangan' => null,
        ];
    }

    /**
     * @param  array<int, int>  $roomIds
     * @return Collection<int, bool>
     */
    private function okupansiSlot(array $roomIds, Carbon $slot, ?string $alasanUmum): Collection
    {
        if ($alasanUmum !== null || $roomIds === []) {
            return collect();
        }

        $okupansi = OccupancyLog::query()
            ->where('slot_mulai', $slot->format('Y-m-d H:i:s'))
            ->whereIn('room_id', $roomIds)
            ->pluck('is_occupied', 'room_id');

        if ($okupansi->isNotEmpty()) {
            return $okupansi;
        }

        $slotTerbaru = OccupancyLog::query()
            ->where('slot_mulai', '>=', $slot->copy()->startOfDay()->format('Y-m-d H:i:s'))
            ->where('slot_mulai', '<=', $slot->format('Y-m-d H:i:s'))
            ->whereIn('room_id', $roomIds)
            ->max('slot_mulai');

        if ($slotTerbaru === null) {
            return collect();
        }

        return OccupancyLog::query()
            ->where('slot_mulai', $slotTerbaru)
            ->whereIn('room_id', $roomIds)
            ->pluck('is_occupied', 'room_id');
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function tentukanStatus(int $roomId, Collection $okupansi, ?string $alasanUmum): array
    {
        if ($alasanUmum !== null) {
            return [self::TIDAK_ADA_DATA, $alasanUmum];
        }

        if (! $okupansi->has($roomId)) {
            return [self::TIDAK_ADA_DATA, 'Data okupansi untuk slot ini belum tersedia.'];
        }

        return [(bool) $okupansi->get($roomId) ? self::TERISI : self::KOSONG, null];
    }

    /**
     * Jadwal hari ini yang belum selesai: berlangsung atau berikutnya. Tanpa nama dosen.
     *
     * @param  array<int, int>  $roomIds
     */
    private function jadwalBerikutnya(array $roomIds, Carbon $waktu): Collection
    {
        $hari = $this->namaHari($waktu);

        if ($roomIds === [] || $hari === []) {
            return collect();
        }

        $jam = $waktu->format('H:i:s');

        return DB::table('schedules')
            ->whereIn('room_id', $roomIds)
            ->whereIn('hari', $hari)
            ->where('jam_selesai', '>', $jam)
            ->orderBy('jam_mulai')
            ->get(['room_id', 'mata_kuliah', 'jam_mulai', 'jam_selesai'])
            ->groupBy('room_id')
            ->map(function (Collection $baris) use ($jam) {
                $pertama = $baris->first();

                return [
                    'mata_kuliah' => $pertama->mata_kuliah,
                    'mulai' => substr($pertama->jam_mulai, 0, 5),
                    'selesai' => substr($pertama->jam_selesai, 0, 5),
                    'berlangsung' => $pertama->jam_mulai <= $jam,
                ];
            });
    }

    /**
     * Ejaan hari pada data jadwal (Jum'at dan Jumat dianggap sama). Akhir pekan tidak ada jadwal.
     *
     * @return array<int, string>
     */
    private function namaHari(Carbon $waktu): array
    {
        return match ($waktu->dayOfWeekIso) {
            1 => ['Senin'],
            2 => ['Selasa'],
            3 => ['Rabu'],
            4 => ['Kamis'],
            5 => ["Jum'at", 'Jumat'],
            default => [],
        };
    }

    /**
     * Lokasi pada data tidak seragam ("Gedung lantai  6", "GEDUNG LANTAI 6"), jadi dinormalkan.
     *
     * @return array{kunci: string, label: string}
     */
    private function lokasiNormal(?string $lokasi): array
    {
        $bersih = Str::of((string) $lokasi)->squish();

        if ($bersih->isEmpty()) {
            return ['kunci' => self::KUNCI_TANPA_LOKASI, 'label' => 'Lokasi belum diisi'];
        }

        return [
            'kunci' => (string) $bersih->lower(),
            'label' => Str::title((string) $bersih->lower()),
        ];
    }

    /**
     * @return Collection<string, string> kunci lokasi => label
     */
    private function pilihanLokasi(): Collection
    {
        return Room::query()
            ->pluck('lokasi')
            ->map(fn ($lokasi) => $this->lokasiNormal($lokasi))
            ->unique('kunci')
            ->sortBy('label')
            ->mapWithKeys(fn (array $lokasi) => [$lokasi['kunci'] => $lokasi['label']]);
    }
}
