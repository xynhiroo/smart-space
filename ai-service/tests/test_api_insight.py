"""Tes endpoint GET /insights (SS3-05)."""

from datetime import date, datetime, time

import pytest
from fastapi.testclient import TestClient

from app.database import get_db
from app.main import app
from app.models import ClassificationResult, Room, Schedule, ThresholdSetting

# Tanggal jauh di depan supaya tidak bertabrakan dengan data lain di database test.
SENIN = date(2031, 3, 3)
SELASA = date(2031, 3, 4)
RABU = date(2031, 3, 5)


@pytest.fixture
def klien(db_session, internal_token_headers):
    app.dependency_overrides[get_db] = lambda: db_session
    try:
        yield TestClient(app, headers=internal_token_headers)
    finally:
        app.dependency_overrides.clear()


def _isi_threshold(db_session):
    db_session.query(ThresholdSetting).delete()
    for key, value in {
        "empty_min_occupied_minutes": "10",
        "outside_schedule_min_minutes": "30",
        "utilization_low_max": "40",
        "utilization_medium_max": "80",
    }.items():
        db_session.add(ThresholdSetting(key=key, value=value))
    db_session.flush()


def _siapkan_data(db_session):
    ruang = Room(nama_ruangan="UJI-SS3-05-A", status="tersedia")
    db_session.add(ruang)
    db_session.flush()
    jadwal = Schedule(
        room_id=ruang.id, hari="Senin", jam_mulai=time(8, 0),
        jam_selesai=time(10, 0), mata_kuliah="Mata Kuliah Uji",
    )
    db_session.add(jadwal)
    db_session.flush()

    def hasil(tanggal, status, terjadwal, terpakai, schedule_id, rule):
        db_session.add(
            ClassificationResult(
                room_id=ruang.id,
                schedule_id=schedule_id,
                tanggal=tanggal,
                waktu_mulai=time(8, 0),
                waktu_selesai=time(10, 0),
                status=status,
                menit_terjadwal=terjadwal,
                menit_terpakai=terpakai,
                utilisasi_pct=(terpakai * 100 / terjadwal) if terjadwal else None,
                rule_id=rule,
                penjelasan="Uji",
                computed_at=datetime(2031, 3, 6, 0, 0, 0),
            )
        )

    hasil(SENIN, "sesuai_jadwal", 120, 120, jadwal.id, "R01")
    hasil(SELASA, "kosong_meski_terjadwal", 120, 0, jadwal.id, "R02")
    hasil(RABU, "dipakai_di_luar_jadwal", 0, 90, None, "R03")
    db_session.flush()
    return ruang


def _params(mulai=SENIN, selesai=RABU):
    return {"tanggal_mulai": str(mulai), "tanggal_selesai": str(selesai)}


def test_insights_menyusun_kalimat_dari_hasil_klasifikasi(klien, db_session):
    _isi_threshold(db_session)
    _siapkan_data(db_session)

    respons = klien.get("/insights", params=_params())

    assert respons.status_code == 200
    isi = respons.json()
    assert isi["ada_data"] is True
    assert isi["ringkasan_utama"] == (
        "Pada periode 2031-03-03 s.d. 2031-03-05 tercatat 3 sesi: 1 sesi sesuai jadwal (33.3%), "
        "1 sesi kosong meski terjadwal, dan 1 episode dipakai di luar jadwal."
    )
    assert isi["sorotan_utilisasi"] == (
        "Ruang UJI-SS3-05-A dijadwalkan 4.0 jam dan terpakai 2.0 jam (utilisasi 50.0%)."
    )
    assert "hari Selasa (1 sesi)" in isi["pola_sesi_kosong"]
    assert "total 1.5 jam" in isi["episode_luar_jadwal"]
    assert "data simulasi" in isi["catatan_keterbatasan"]


def test_insights_tanpa_data_menjawab_200_dengan_pesan_belum_ada_data(klien, db_session):
    _isi_threshold(db_session)

    respons = klien.get("/insights", params=_params(date(2032, 1, 1), date(2032, 1, 7)))

    assert respons.status_code == 200
    isi = respons.json()
    assert isi["ada_data"] is False
    assert isi["ringkasan_utama"] == (
        "Belum ada data hasil klasifikasi pada periode 2032-01-01 sampai 2032-01-07."
    )


def test_insights_menolak_periode_terbalik_dan_parameter_hilang(klien):
    assert klien.get("/insights", params=_params(RABU, SENIN)).status_code == 422
    assert klien.get("/insights").status_code == 422
    assert klien.get("/insights", params={"tanggal_mulai": "bukan-tanggal", "tanggal_selesai": str(RABU)}).status_code == 422


def test_insights_500_bila_ambang_tidak_lengkap(klien, db_session):
    db_session.query(ThresholdSetting).delete()
    db_session.flush()

    assert klien.get("/insights", params=_params()).status_code == 500


def test_insights_menolak_tanpa_token_atau_token_salah(db_session, internal_token_headers):
    app.dependency_overrides[get_db] = lambda: db_session
    try:
        tanpa_header = TestClient(app)
        assert tanpa_header.get("/insights", params=_params()).status_code == 401
        salah = TestClient(app, headers={"X-Internal-Token": "token-salah"})
        assert salah.get("/insights", params=_params()).status_code == 403
    finally:
        app.dependency_overrides.clear()
