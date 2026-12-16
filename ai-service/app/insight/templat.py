"""Insight otomatis berbasis templat kalimat (SS3-05).

Fungsi murni: tidak membaca database, tidak memakai LLM atau API eksternal, dan tidak
menyimpan angka ambang (batas kategori dikirim lewat argumen). Kalimat bersifat netral
dan deskriptif: tidak menyarankan memindahkan atau mengubah jadwal.
"""

from __future__ import annotations

from collections import Counter
from dataclasses import dataclass
from datetime import date
from decimal import ROUND_HALF_UP, Decimal
from typing import Mapping, Sequence

from app.analytics.utilization import Sesi, StatistikRuang, hitung_statistik_ruang

STATUS_SESUAI_JADWAL = "sesuai_jadwal"
STATUS_KOSONG_TERJADWAL = "kosong_meski_terjadwal"
STATUS_DIPAKAI_LUAR_JADWAL = "dipakai_di_luar_jadwal"
STATUS_DIKENAL = (STATUS_SESUAI_JADWAL, STATUS_KOSONG_TERJADWAL, STATUS_DIPAKAI_LUAR_JADWAL)

NAMA_HARI = ("Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu")

CATATAN_KETERBATASAN = (
    "Seluruh angka berasal dari data simulasi. Pemakaian ruangan yang disetujui secara "
    "manual melalui Tata Usaha tidak tercatat sebagai jadwal resmi sehingga dapat muncul "
    "sebagai pemakaian di luar jadwal."
)


@dataclass(frozen=True)
class BarisHasil:
    """Satu baris classification_results yang dibutuhkan untuk menyusun insight."""

    room_id: int
    tanggal: date
    status: str
    menit_terjadwal: int
    menit_terpakai: int
    schedule_id: int | None


@dataclass(frozen=True)
class Insight:
    """Kesimpulan analisis satu periode dalam kalimat biasa."""

    ada_data: bool
    ringkasan_utama: str
    sorotan_utilisasi: str | None
    pola_sesi_kosong: str | None
    episode_luar_jadwal: str | None
    catatan_keterbatasan: str


def _bulatkan(nilai: float, desimal: int) -> float:
    """Pembulatan ROUND_HALF_UP, sama dengan pembulatan di PHP dan di endpoint /utilization."""
    pola = Decimal(10) ** -desimal
    return float(Decimal(str(nilai)).quantize(pola, rounding=ROUND_HALF_UP))


def _nama(nama_ruang: Mapping[int, str], room_id: int) -> str:
    return nama_ruang.get(room_id, f"Ruang #{room_id}")


def _terbanyak(hitungan: Counter) -> tuple[int, int]:
    """Kunci dengan hitungan terbanyak. Bila seri, kunci terkecil (deterministik)."""
    return sorted(hitungan.items(), key=lambda pasangan: (-pasangan[1], pasangan[0]))[0]


def _sorotan_utilisasi(
    statistik: Sequence[StatistikRuang], nama_ruang: Mapping[int, str]
) -> str | None:
    terhitung = [s for s in statistik if s.utilisasi_pct is not None]
    if not terhitung:
        return None

    tertinggi = max(terhitung, key=lambda s: _bulatkan(s.utilisasi_pct, 2))
    terendah = min(terhitung, key=lambda s: _bulatkan(s.utilisasi_pct, 2))

    jam_pakai_tinggi = _bulatkan(tertinggi.menit_terpakai / 60, 1)
    jam_jadwal_tinggi = _bulatkan(tertinggi.menit_terjadwal / 60, 1)
    persen_tinggi = _bulatkan(tertinggi.utilisasi_pct, 2)

    if tertinggi.room_id == terendah.room_id:
        return (
            f"Ruang {_nama(nama_ruang, tertinggi.room_id)} dijadwalkan {jam_jadwal_tinggi:.1f} jam "
            f"dan terpakai {jam_pakai_tinggi:.1f} jam (utilisasi {persen_tinggi:.1f}%)."
        )

    jam_pakai_rendah = _bulatkan(terendah.menit_terpakai / 60, 1)
    jam_jadwal_rendah = _bulatkan(terendah.menit_terjadwal / 60, 1)
    persen_rendah = _bulatkan(terendah.utilisasi_pct, 2)
    return (
        f"Utilisasi tertinggi tercatat pada {_nama(nama_ruang, tertinggi.room_id)} "
        f"(terpakai {jam_pakai_tinggi:.1f} jam dari {jam_jadwal_tinggi:.1f} jam terjadwal; "
        f"{persen_tinggi:.1f}%), sedangkan yang terendah pada {_nama(nama_ruang, terendah.room_id)} "
        f"(terpakai {jam_pakai_rendah:.1f} jam dari {jam_jadwal_rendah:.1f} jam terjadwal; "
        f"{persen_rendah:.1f}%)."
    )


def _pola_sesi_kosong(baris: Sequence[BarisHasil], nama_ruang: Mapping[int, str]) -> str:
    kosong = [b for b in baris if b.status == STATUS_KOSONG_TERJADWAL]
    if not kosong:
        return "Tidak ada sesi kosong meski terjadwal pada periode ini."

    hari, jumlah_hari = _terbanyak(Counter(b.tanggal.weekday() for b in kosong))
    room_id, jumlah_ruang = _terbanyak(Counter(b.room_id for b in kosong))
    return (
        f"Terdapat {len(kosong)} sesi kosong meski terjadwal; paling sering pada hari "
        f"{NAMA_HARI[hari]} ({jumlah_hari} sesi) dan paling banyak pada "
        f"{_nama(nama_ruang, room_id)} ({jumlah_ruang} sesi)."
    )


def _episode_luar_jadwal(baris: Sequence[BarisHasil], nama_ruang: Mapping[int, str]) -> str:
    luar = [b for b in baris if b.status == STATUS_DIPAKAI_LUAR_JADWAL]
    if not luar:
        return "Tidak tercatat episode dipakai di luar jadwal pada periode ini."

    total_jam = _bulatkan(sum(b.menit_terpakai for b in luar) / 60, 1)
    room_id, jumlah_ruang = _terbanyak(Counter(b.room_id for b in luar))
    return (
        f"Tercatat {len(luar)} episode dipakai di luar jadwal dengan total {total_jam:.1f} jam; "
        f"paling banyak pada {_nama(nama_ruang, room_id)} ({jumlah_ruang} episode)."
    )


def susun_insight_periode(
    baris: Sequence[BarisHasil],
    nama_ruang: Mapping[int, str],
    tanggal_mulai: date,
    tanggal_selesai: date,
    batas_rendah: float,
    batas_sedang: float,
) -> Insight:
    """Menyusun kesimpulan analisis periode dari hasil klasifikasi.

    Batas kategori dikirim pemanggil (dibaca dari threshold_settings), bukan ditulis di sini.
    """
    dalam_periode = [
        b for b in baris
        if tanggal_mulai <= b.tanggal <= tanggal_selesai and b.status in STATUS_DIKENAL
    ]

    if not dalam_periode:
        return Insight(
            ada_data=False,
            ringkasan_utama=(
                "Belum ada data hasil klasifikasi pada periode "
                f"{tanggal_mulai.isoformat()} sampai {tanggal_selesai.isoformat()}."
            ),
            sorotan_utilisasi=None,
            pola_sesi_kosong=None,
            episode_luar_jadwal=None,
            catatan_keterbatasan=CATATAN_KETERBATASAN,
        )

    jumlah = Counter(b.status for b in dalam_periode)
    total = len(dalam_periode)
    sesuai = jumlah[STATUS_SESUAI_JADWAL]
    kosong = jumlah[STATUS_KOSONG_TERJADWAL]
    luar = jumlah[STATUS_DIPAKAI_LUAR_JADWAL]
    persen_sesuai = _bulatkan(sesuai * 100 / total, 1)

    ringkasan_utama = (
        f"Pada periode {tanggal_mulai.isoformat()} s.d. {tanggal_selesai.isoformat()} "
        f"tercatat {total} sesi: {sesuai} sesi sesuai jadwal ({persen_sesuai:.1f}%), "
        f"{kosong} sesi kosong meski terjadwal, dan {luar} episode dipakai di luar jadwal."
    )

    sesi = [
        Sesi(
            room_id=b.room_id,
            tanggal=b.tanggal,
            menit_terjadwal=b.menit_terjadwal,
            menit_terpakai=b.menit_terpakai,
        )
        for b in dalam_periode
        if b.schedule_id is not None
    ]
    statistik = hitung_statistik_ruang(
        sesi,
        tanggal_mulai,
        tanggal_selesai,
        batas_rendah,
        batas_sedang,
        daftar_room_id=nama_ruang.keys(),
    )

    return Insight(
        ada_data=True,
        ringkasan_utama=ringkasan_utama,
        sorotan_utilisasi=_sorotan_utilisasi(list(statistik.values()), nama_ruang),
        pola_sesi_kosong=_pola_sesi_kosong(dalam_periode, nama_ruang),
        episode_luar_jadwal=_episode_luar_jadwal(dalam_periode, nama_ruang),
        catatan_keterbatasan=CATATAN_KETERBATASAN,
    )
