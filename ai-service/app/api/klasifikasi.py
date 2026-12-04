"""Endpoint POST /classify (SS2-05).

Menjalankan runner klasifikasi (app.classification.runner) lalu menyimpan hasilnya
ke classification_results. Python hanya boleh menulis occupancy_logs dan
classification_results (DATA_CONTRACT Bagian 3).
"""

from __future__ import annotations

import hmac
import os
from datetime import date, datetime, time, timedelta

from fastapi import APIRouter, Depends, Header, HTTPException
from pydantic import BaseModel, Field
from sqlalchemy.orm import Session

from app.classification.runner import jalankan_klasifikasi
from app.database import get_db
from app.models import OccupancyLog, Room

router = APIRouter()

BATAS_HARI = 400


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


class PermintaanKlasifikasi(BaseModel):
    tanggal_mulai: date
    tanggal_selesai: date
    room_id: int | None = Field(default=None, ge=1)


class KlasifikasiOut(BaseModel):
    tanggal_mulai: date
    tanggal_selesai: date
    jumlah_ruang: int
    jumlah_baris: int
    per_status: dict[str, int]


def _waktu_evaluasi_default(tanggal_selesai: date) -> datetime:
    """Sama dengan CLI: tengah malam hari sesudah tanggal_selesai."""
    return datetime.combine(tanggal_selesai + timedelta(days=1), time(0, 0, 0))


def _ada_data_okupansi(
    session: Session, tanggal_mulai: date, tanggal_selesai: date, room_id: int | None
) -> bool:
    kueri = session.query(OccupancyLog.room_id).filter(
        OccupancyLog.slot_mulai >= datetime.combine(tanggal_mulai, time.min),
        OccupancyLog.slot_mulai <= datetime.combine(tanggal_selesai, time.max),
    )
    if room_id is not None:
        kueri = kueri.filter(OccupancyLog.room_id == room_id)
    return kueri.first() is not None


@router.post(
    "/classify",
    response_model=KlasifikasiOut,
    dependencies=[Depends(verifikasi_token_internal)],
    summary="Jalankan klasifikasi dan simpan hasilnya",
    description=(
        "Mengganti hasil klasifikasi pada ruang dan rentang tanggal itu (idempoten). "
        "Menjawab 404 bila ruang tidak ada dan 409 bila belum ada data okupansi "
        "pada rentang itu."
    ),
)
def klasifikasikan(
    permintaan: PermintaanKlasifikasi,
    session: Session = Depends(get_db),
) -> KlasifikasiOut:
    if permintaan.tanggal_mulai > permintaan.tanggal_selesai:
        raise HTTPException(
            status_code=422,
            detail="tanggal_mulai tidak boleh setelah tanggal_selesai.",
        )
    if (permintaan.tanggal_selesai - permintaan.tanggal_mulai).days + 1 > BATAS_HARI:
        raise HTTPException(
            status_code=422,
            detail=f"Rentang tanggal maksimal {BATAS_HARI} hari.",
        )

    if permintaan.room_id is not None and session.get(Room, permintaan.room_id) is None:
        raise HTTPException(
            status_code=404,
            detail=f"Ruang dengan id {permintaan.room_id} tidak ditemukan.",
        )

    if not _ada_data_okupansi(
        session, permintaan.tanggal_mulai, permintaan.tanggal_selesai, permintaan.room_id
    ):
        raise HTTPException(
            status_code=409,
            detail="Belum ada data okupansi pada rentang tanggal itu.",
        )

    try:
        ringkasan = jalankan_klasifikasi(
            session=session,
            tanggal_mulai=permintaan.tanggal_mulai,
            tanggal_selesai=permintaan.tanggal_selesai,
            waktu_evaluasi=_waktu_evaluasi_default(permintaan.tanggal_selesai),
            daftar_room_id=[permintaan.room_id] if permintaan.room_id is not None else None,
        )
        session.commit()
    except ValueError as galat:
        session.rollback()
        raise HTTPException(status_code=500, detail=f"Klasifikasi gagal: {galat}") from galat
    except Exception:
        session.rollback()
        raise

    return KlasifikasiOut(
        tanggal_mulai=ringkasan.tanggal_mulai,
        tanggal_selesai=ringkasan.tanggal_selesai,
        jumlah_ruang=ringkasan.jumlah_ruang,
        jumlah_baris=ringkasan.total_baris,
        per_status=ringkasan.jumlah_baris_per_status,
    )
