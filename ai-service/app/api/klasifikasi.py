"""Endpoint POST /classify (SS2-05).

Menjalankan runner klasifikasi (app.classification.runner) lalu menyimpan hasilnya
ke classification_results. Python hanya boleh menulis occupancy_logs dan
classification_results (DATA_CONTRACT Bagian 3).
"""

from __future__ import annotations

import logging
from datetime import date, datetime, time, timedelta

from fastapi import APIRouter, Depends, HTTPException
from pydantic import BaseModel, Field
from sqlalchemy.orm import Session

from app.api.keamanan import verifikasi_token_internal
from app.classification.runner import jalankan_klasifikasi
from app.database import get_db
from app.models import OccupancyLog, Room

logger = logging.getLogger(__name__)
router = APIRouter(dependencies=[Depends(verifikasi_token_internal)])

BATAS_HARI = 400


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
        logger.exception("Klasifikasi gagal.")
        raise HTTPException(
            status_code=500,
            detail="Klasifikasi gagal. Periksa log layanan.",
        ) from galat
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
