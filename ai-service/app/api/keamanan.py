"""Autentikasi internal dan validasi konfigurasi startup untuk AI Service."""

from __future__ import annotations

import hmac
import os

from fastapi import Header, HTTPException

TOKEN_CONTOH_TERLARANG = frozenset({
    "ganti-dengan-token-internal-rahasia",
    "smart-space-internal-secret-token",
})
PANJANG_MINIMAL_TOKEN_PROD = 32


def validasi_konfigurasi_startup() -> None:
    """Memastikan konfigurasi AI_SERVICE_TOKEN aman saat berjalan di environment production."""
    app_env = os.getenv("APP_ENV", "local").strip().lower()
    if app_env != "production":
        return

    token = os.getenv("AI_SERVICE_TOKEN", "").strip()
    if (
        not token
        or len(token) < PANJANG_MINIMAL_TOKEN_PROD
        or token in TOKEN_CONTOH_TERLARANG
    ):
        raise RuntimeError(
            "Konfigurasi production tidak valid: AI_SERVICE_TOKEN wajib diisi minimal 32 karakter dan tidak boleh memakai nilai contoh."
        )


def verifikasi_token_internal(
    x_internal_token: str | None = Header(default=None, alias="X-Internal-Token"),
    authorization: str | None = Header(default=None, alias="Authorization"),
) -> None:
    """Memastikan request berasal dari layanan internal yang memiliki AI_SERVICE_TOKEN valid."""
    expected = os.getenv("AI_SERVICE_TOKEN", "").strip()
    if not expected:
        raise HTTPException(
            status_code=500,
            detail="Konfigurasi server tidak lengkap: AI_SERVICE_TOKEN belum diset.",
        )

    token = (x_internal_token or "").strip()
    if not token and authorization:
        skema, _, nilai = authorization.strip().partition(" ")
        if skema.lower() == "bearer":
            token = nilai.strip()

    if not token:
        raise HTTPException(
            status_code=401,
            detail="Token internal diperlukan untuk mengakses endpoint ini.",
        )

    if not hmac.compare_digest(token.encode("utf-8"), expected.encode("utf-8")):
        raise HTTPException(
            status_code=403,
            detail="Token internal tidak valid.",
        )
