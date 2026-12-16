"""Endpoint GET /insights (SS3-05).

Hanya membaca database. Kalimat disusun oleh fungsi murni di app.insight.templat.
"""

from __future__ import annotations

import logging
from dataclasses import asdict
from datetime import date

from fastapi import APIRouter, Depends, HTTPException, Query
from pydantic import BaseModel
from sqlalchemy.orm import Session

from app.api.keamanan import verifikasi_token_internal
from app.classification.pemuat import muat_ambang
from app.database import get_db
from app.insight.templat import BarisHasil, susun_insight_periode
from app.models import ClassificationResult, Room

logger = logging.getLogger(__name__)
router = APIRouter(dependencies=[Depends(verifikasi_token_internal)])


class InsightOut(BaseModel):
    tanggal_mulai: date
    tanggal_selesai: date
    ada_data: bool
    ringkasan_utama: str
    sorotan_utilisasi: str | None
    pola_sesi_kosong: str | None
    episode_luar_jadwal: str | None
    catatan_keterbatasan: str


@router.get(
    "/insights",
    response_model=InsightOut,
    summary="Kesimpulan analisis periode dalam kalimat biasa",
    description=(
        "Kalimat disusun dari templat tetap (tanpa LLM dan tanpa API eksternal) memakai hasil "
        "klasifikasi dan statistik utilisasi. Bersifat deskriptif dan tidak menyarankan "
        "perubahan jadwal."
    ),
)
def insight_periode(
    tanggal_mulai: date = Query(..., description="Tanggal awal, format YYYY-MM-DD."),
    tanggal_selesai: date = Query(..., description="Tanggal akhir, format YYYY-MM-DD."),
    session: Session = Depends(get_db),
) -> InsightOut:
    if tanggal_mulai > tanggal_selesai:
        raise HTTPException(
            status_code=422,
            detail="tanggal_mulai tidak boleh setelah tanggal_selesai.",
        )

    try:
        ambang = muat_ambang(session)
    except ValueError as galat:
        logger.exception("Pengaturan ambang tidak dapat dipakai.")
        raise HTTPException(
            status_code=500,
            detail="Konfigurasi ambang tidak valid. Periksa log layanan.",
        ) from galat

    nama_ruang = {
        id_ruang: nama
        for id_ruang, nama in session.query(Room.id, Room.nama_ruangan).order_by(Room.id)
    }
    baris = [
        BarisHasil(
            room_id=b.room_id,
            tanggal=b.tanggal,
            status=b.status,
            menit_terjadwal=b.menit_terjadwal,
            menit_terpakai=b.menit_terpakai,
            schedule_id=b.schedule_id,
        )
        for b in session.query(
            ClassificationResult.room_id,
            ClassificationResult.tanggal,
            ClassificationResult.status,
            ClassificationResult.menit_terjadwal,
            ClassificationResult.menit_terpakai,
            ClassificationResult.schedule_id,
        ).filter(ClassificationResult.tanggal.between(tanggal_mulai, tanggal_selesai))
    ]

    try:
        insight = susun_insight_periode(
            baris,
            nama_ruang,
            tanggal_mulai,
            tanggal_selesai,
            ambang.batas_rendah,
            ambang.batas_sedang,
        )
    except ValueError as galat:
        logger.exception("Data classification_results tidak konsisten.")
        raise HTTPException(
            status_code=500,
            detail="Terjadi kesalahan internal saat menyusun insight. Periksa log layanan.",
        ) from galat

    return InsightOut(
        tanggal_mulai=tanggal_mulai,
        tanggal_selesai=tanggal_selesai,
        **asdict(insight),
    )
