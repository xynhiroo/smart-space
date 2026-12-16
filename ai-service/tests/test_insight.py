"""Tes insight otomatis berbasis templat (SS3-05)."""

from datetime import date

from app.insight.templat import CATATAN_KETERBATASAN, BarisHasil, susun_insight_periode

MULAI = date(2026, 12, 14)  # Senin
SELESAI = date(2026, 12, 18)
NAMA = {1: "Ruang A", 2: "Ruang B"}
SESUAI = "sesuai_jadwal"
KOSONG = "kosong_meski_terjadwal"
LUAR = "dipakai_di_luar_jadwal"


def baris(tanggal, status, room_id=1, terjadwal=120, terpakai=120, schedule_id=1):
    return BarisHasil(room_id, tanggal, status, terjadwal, terpakai, schedule_id)


def luar(tanggal, room_id=1, menit=90):
    return BarisHasil(room_id, tanggal, LUAR, 0, menit, None)


def susun(data, nama=NAMA, mulai=MULAI, selesai=SELESAI):
    return susun_insight_periode(data, nama, mulai, selesai, 40, 80)


def test_tanpa_data_menyatakan_belum_ada_data_dan_tetap_memuat_catatan():
    hasil = susun([])

    assert hasil.ada_data is False
    assert hasil.ringkasan_utama == (
        "Belum ada data hasil klasifikasi pada periode 2026-12-14 sampai 2026-12-18."
    )
    assert hasil.sorotan_utilisasi is None
    assert hasil.pola_sesi_kosong is None
    assert hasil.episode_luar_jadwal is None
    assert hasil.catatan_keterbatasan == CATATAN_KETERBATASAN


def test_baris_di_luar_periode_diabaikan():
    hasil = susun([baris(date(2026, 12, 20), SESUAI)])

    assert hasil.ada_data is False


def test_ringkasan_utama_menghitung_status_dan_persen_sesuai():
    data = [
        baris(date(2026, 12, 14), SESUAI),
        baris(date(2026, 12, 15), KOSONG, terpakai=0),
        luar(date(2026, 12, 16)),
    ]

    hasil = susun(data)

    assert hasil.ringkasan_utama == (
        "Pada periode 2026-12-14 s.d. 2026-12-18 tercatat 3 sesi: 1 sesi sesuai jadwal (33.3%), "
        "1 sesi kosong meski terjadwal, dan 1 episode dipakai di luar jadwal."
    )


def test_sorotan_menyebut_ruang_tertinggi_dan_terendah_dengan_angka_sumber():
    data = [
        baris(date(2026, 12, 14), SESUAI, room_id=1, terjadwal=120, terpakai=120),
        baris(date(2026, 12, 14), KOSONG, room_id=2, terjadwal=120, terpakai=30),
    ]

    hasil = susun(data)

    assert hasil.sorotan_utilisasi == (
        "Utilisasi tertinggi tercatat pada Ruang A (terpakai 2.0 jam dari 2.0 jam terjadwal; 100.0%), "
        "sedangkan yang terendah pada Ruang B (terpakai 0.5 jam dari 2.0 jam terjadwal; 25.0%)."
    )


def test_sorotan_satu_ruang_memakai_pembulatan_setengah_ke_atas():
    data = [baris(date(2026, 12, 14), SESUAI, terjadwal=180, terpakai=135)]

    hasil = susun(data)

    # 135 menit = 2.25 jam, dibulatkan setengah ke atas menjadi 2.3
    assert hasil.sorotan_utilisasi == (
        "Ruang Ruang A dijadwalkan 3.0 jam dan terpakai 2.3 jam (utilisasi 75.0%)."
    )


def test_ruang_tanpa_jadwal_tidak_masuk_sorotan():
    data = [luar(date(2026, 12, 14), room_id=2)]

    hasil = susun(data)

    assert hasil.sorotan_utilisasi is None


def test_pola_sesi_kosong_menyebut_hari_dan_ruang_terbanyak():
    data = [
        baris(date(2026, 12, 15), KOSONG, room_id=2, terpakai=0),
        baris(date(2026, 12, 15), KOSONG, room_id=2, terpakai=0),
        baris(date(2026, 12, 16), KOSONG, room_id=1, terpakai=0),
    ]

    hasil = susun(data)

    assert hasil.pola_sesi_kosong == (
        "Terdapat 3 sesi kosong meski terjadwal; paling sering pada hari Selasa (2 sesi) "
        "dan paling banyak pada Ruang B (2 sesi)."
    )


def test_pola_sesi_kosong_seri_memilih_hari_yang_lebih_awal():
    data = [
        baris(date(2026, 12, 15), KOSONG, terpakai=0),
        baris(date(2026, 12, 14), KOSONG, terpakai=0),
    ]

    hasil = susun(data)

    assert "paling sering pada hari Senin (1 sesi)" in hasil.pola_sesi_kosong


def test_tanpa_sesi_kosong_dan_tanpa_episode_tetap_ada_kalimat():
    hasil = susun([baris(date(2026, 12, 14), SESUAI)])

    assert hasil.pola_sesi_kosong == "Tidak ada sesi kosong meski terjadwal pada periode ini."
    assert hasil.episode_luar_jadwal == "Tidak tercatat episode dipakai di luar jadwal pada periode ini."


def test_episode_luar_jadwal_menyebut_jumlah_total_jam_dan_ruang_terbanyak():
    data = [
        baris(date(2026, 12, 14), SESUAI),
        luar(date(2026, 12, 15), room_id=2, menit=90),
        luar(date(2026, 12, 16), room_id=2, menit=30),
        luar(date(2026, 12, 17), room_id=1, menit=60),
    ]

    hasil = susun(data)

    assert hasil.episode_luar_jadwal == (
        "Tercatat 3 episode dipakai di luar jadwal dengan total 3.0 jam; "
        "paling banyak pada Ruang B (2 episode)."
    )


def test_ruang_tidak_dikenal_memakai_nama_cadangan():
    data = [baris(date(2026, 12, 14), KOSONG, room_id=99, terpakai=0)]

    hasil = susun(data, nama={})

    assert "Ruang #99" in hasil.pola_sesi_kosong


def test_hasil_deterministik_tidak_bergantung_urutan_masukan():
    data = [
        baris(date(2026, 12, 14), SESUAI, room_id=1),
        baris(date(2026, 12, 15), KOSONG, room_id=2, terpakai=0),
        baris(date(2026, 12, 16), KOSONG, room_id=1, terpakai=0),
        luar(date(2026, 12, 17), room_id=2),
    ]

    assert susun(data) == susun(list(reversed(data)))


def test_kalimat_netral_tidak_menyarankan_perubahan_jadwal():
    data = [
        baris(date(2026, 12, 14), SESUAI, room_id=1),
        baris(date(2026, 12, 15), KOSONG, room_id=2, terpakai=0),
        luar(date(2026, 12, 17), room_id=2),
    ]
    hasil = susun(data)
    teks = " ".join(
        t for t in (
            hasil.ringkasan_utama,
            hasil.sorotan_utilisasi,
            hasil.pola_sesi_kosong,
            hasil.episode_luar_jadwal,
            hasil.catatan_keterbatasan,
        ) if t
    ).lower()

    for kata in ("pindah", "relokasi", "disarankan", "sebaiknya", "rekomendasi", "ubah jadwal", "ganti jadwal"):
        assert kata not in teks


def test_catatan_menyebut_data_simulasi_dan_pemakaian_lewat_tata_usaha():
    hasil = susun([baris(date(2026, 12, 14), SESUAI)])

    assert "data simulasi" in hasil.catatan_keterbatasan
    assert "Tata Usaha" in hasil.catatan_keterbatasan
