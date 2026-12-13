<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Schedule extends Model
{
    use HasFactory;

    /**
     * Hari yang dipakai pada data jadwal (ejaan mengikuti data yang sudah ada).
     */
    public const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at"];

    public const SUMBER_SEED = 'seed';

    public const SUMBER_OVERRIDE = 'override';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'schedules';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'room_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'mata_kuliah',
        'kelas',
        'dosen',
        'shift',
        'sumber',
    ];

    /**
     * Get the room that owns the schedule.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * Normalkan nama hari ke bentuk resmi (Senin..Jum'at) atau null jika tidak valid.
     */
    public static function normalisasiHari(string $hari): ?string
    {
        $kunci = strtolower(str_replace(["'", '`', '’', ' '], '', trim($hari)));

        return match ($kunci) {
            'senin' => 'Senin',
            'selasa' => 'Selasa',
            'rabu' => 'Rabu',
            'kamis' => 'Kamis',
            'jumat' => "Jum'at",
            default => null,
        };
    }

    public function isOverride(): bool
    {
        return $this->sumber === self::SUMBER_OVERRIDE;
    }

    /**
     * Ejaan hari yang dianggap sama (Jum'at dan Jumat).
     *
     * @return array<int, string>
     */
    public static function hariSetara(string $hari): array
    {
        $kunci = strtolower(str_replace(["'", '`', ' '], '', $hari));

        if ($kunci === 'jumat') {
            return ["Jum'at", 'Jumat'];
        }

        return [$hari];
    }

    /**
     * Cari jadwal lain yang bertumpuk pada ruangan dan hari yang sama.
     *
     * Dua jadwal bertumpuk bila jam_mulai_baru < jam_selesai_lama dan
     * jam_selesai_baru > jam_mulai_lama. Jadwal yang bersambung (selesai sama
     * dengan mulai) tidak dianggap bertumpuk. Saat mengubah jadwal, id yang
     * sedang diubah dikecualikan lewat $kecualiId.
     */
    public static function cariBentrok(
        int $roomId,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        ?int $kecualiId = null
    ): ?self {
        $jamMulai = strlen($jamMulai) === 5 ? $jamMulai.':00' : $jamMulai;
        $jamSelesai = strlen($jamSelesai) === 5 ? $jamSelesai.':00' : $jamSelesai;

        return static::query()
            ->where('room_id', $roomId)
            ->whereIn('hari', static::hariSetara($hari))
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->when($kecualiId !== null, fn ($kueri) => $kueri->where('id', '!=', $kecualiId))
            ->orderBy('jam_mulai')
            ->first();
    }

    /**
     * Jumlah hasil klasifikasi yang memakai jadwal ini.
     */
    public function classificationResultsCount(): int
    {
        return DB::table('classification_results')->where('schedule_id', $this->id)->count();
    }

    /**
     * Pesan penolakan hapus bila jadwal sudah punya hasil klasifikasi, atau null bila boleh dihapus.
     */
    public function getDeletionBlockReason(): ?string
    {
        $jumlah = $this->classificationResultsCount();

        if ($jumlah > 0) {
            return "Jadwal {$this->mata_kuliah} tidak dapat dihapus karena sudah memiliki {$jumlah} hasil klasifikasi. Jadwal yang sudah dipakai dalam hasil klasifikasi dipertahankan agar riwayat analitik tidak hilang.";
        }

        return null;
    }
}
