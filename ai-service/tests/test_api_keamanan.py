from __future__ import annotations

import pytest
from fastapi.testclient import TestClient

from app.api.keamanan import validasi_konfigurasi_startup
from app.main import app, buat_aplikasi


@pytest.mark.parametrize(
    "metode,path,payload",
    [
        ("GET", "/results?tanggal_mulai=2026-10-05&tanggal_selesai=2026-10-06", None),
        ("GET", "/utilization?tanggal_mulai=2026-10-05&tanggal_selesai=2026-10-06", None),
        ("POST", "/predict/risk", {"schedule_id": 1, "tanggal": "2026-10-12"}),
        ("POST", "/classify", {"tanggal_mulai": "2026-10-05", "tanggal_selesai": "2026-10-06"}),
    ],
)
def test_endpoint_terlindungi_menolak_401_tanpa_token_dan_403_token_salah(
    internal_token_headers,
    metode,
    path,
    payload,
):
    klien = TestClient(app)

    resp_tanpa = klien.request(metode, path, json=payload)
    assert resp_tanpa.status_code == 401

    resp_salah = klien.request(
        metode,
        path,
        json=payload,
        headers={"X-Internal-Token": "token-salah-bukan-punya-server"},
    )
    assert resp_salah.status_code == 403


def test_root_dan_health_tetap_publik_tanpa_token(monkeypatch):
    monkeypatch.delenv("AI_SERVICE_TOKEN", raising=False)
    klien = TestClient(app)

    assert klien.get("/").status_code == 200
    assert klien.get("/health").status_code == 200


@pytest.mark.parametrize(
    "token_buruk",
    [
        "",
        "pendek",
        "ganti-dengan-token-internal-rahasia",
        "smart-space-internal-secret-token",
    ],
)
def test_startup_production_menolak_token_lemah_atau_contoh(monkeypatch, token_buruk):
    monkeypatch.setenv("APP_ENV", "production")
    monkeypatch.setenv("AI_SERVICE_TOKEN", token_buruk)

    with pytest.raises(RuntimeError, match="AI_SERVICE_TOKEN"):
        validasi_konfigurasi_startup()

    aplikasi_prod = buat_aplikasi()
    with pytest.raises(RuntimeError, match="AI_SERVICE_TOKEN"):
        with TestClient(aplikasi_prod):
            pass


def test_docs_dinonaktifkan_di_production_dan_aktif_di_local(monkeypatch):
    monkeypatch.setenv("APP_ENV", "production")
    monkeypatch.setenv("AI_SERVICE_TOKEN", "a" * 32)
    aplikasi_prod = buat_aplikasi()
    with TestClient(aplikasi_prod) as klien_prod:
        assert klien_prod.get("/docs").status_code == 404
        assert klien_prod.get("/redoc").status_code == 404
        assert klien_prod.get("/openapi.json").status_code == 404

    monkeypatch.setenv("APP_ENV", "local")
    aplikasi_local = buat_aplikasi()
    with TestClient(aplikasi_local) as klien_local:
        assert klien_local.get("/docs").status_code == 200
        assert klien_local.get("/openapi.json").status_code == 200
