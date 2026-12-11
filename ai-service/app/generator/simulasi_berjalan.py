"""Simulator okupansi berjalan per slot 10 menit untuk membuktikan NFR-01 (SS3-13).

Hanya menulis ke tabel `occupancy_logs` dengan `source = 'dummy'` dan bersifat
idempoten pada kunci unik `(room_id, slot_mulai)`. Tidak mengubah tabel master.
"""

from __future__ import annotations

import argparse
import json
import random
import sys
import time as time_module
from datetime import date, datetime, time, timedelta
from typing import Sequence
from zoneinfo import ZoneInfo

from sqlalchemy.orm import Session

from app.calendar_utils import matches_day_of_week
from app.generator.params import NAMA_OPEN_SPACE
from app.generator.repository import (
    create_db_session_factory,
    resolve_database_url,
)
from app.models import OccupancyLog, Room, Schedule
from app.waktu_operasional import (
    MENIT_PER_SLOT,
    WAKTU_TUTUP,
    is_operational_slot,
)

WIB = ZoneInfo("Asia/Jakarta")
DEFAULT_SEED = 3003


def bulatkan_slot_wib(dt: datetime | None = None) -> tuple[date, time]:
    """Kembalikan tanggal dan slot 10 menit berjalan dalam zona waktu WIB."""
    sekarang = dt.astimezone(WIB) if dt is not None else datetime.now(WIB)
    menit_bulat = (sekarang.minute // MENIT_PER_SLOT) * MENIT_PER_SLOT
    return sekarang.date(), time(sekarang.hour, menit_bulat)


def daftar_slot_berjalan(
    tanggal: date,
    slot_awal: time,
    jumlah_slot: int = 1,
) -> list[datetime]:
    """Susun daftar slot operasional WIB dimulai dari `slot_awal`.

    Slot di luar 07:00-23:00 atau pada jeda 17:00-17:10 diabaikan.
    """
    if jumlah_slot <= 0:
        return []

    if jumlah_slot == 1:
        if not is_operational_slot(slot_awal):
            return []
        return [datetime.combine(tanggal, slot_awal)]

    hasil: list[datetime] = []
    menit_bulat = (slot_awal.minute // MENIT_PER_SLOT) * MENIT_PER_SLOT
    kursor = datetime.combine(tanggal, time(slot_awal.hour, menit_bulat))
    batas_tutup = datetime.combine(tanggal, WAKTU_TUTUP)
    langkah = timedelta(minutes=MENIT_PER_SLOT)

    while kursor < batas_tutup and len(hasil) < jumlah_slot:
        if is_operational_slot(kursor):
            hasil.append(kursor)
        kursor += langkah

    return hasil


def tentukan_okupansi_slot(
    room: Room,
    slot_dt: datetime,
    schedules_hari: Sequence[Schedule],
    seed: int,
) -> bool:
    """Tentukan status is_occupied secara deterministik untuk satu ruang dan slot."""
    rng = random.Random(f"{seed}:{room.id}:{slot_dt.isoformat()}")
    waktu_slot = slot_dt.time()

    sedang_terjadwal = any(
        s.room_id == room.id and s.jam_mulai <= waktu_slot < s.jam_selesai
        for s in schedules_hari
    )

    if sedang_terjadwal:
        prob = 0.85
    elif room.nama_ruangan in NAMA_OPEN_SPACE:
        prob = 0.20
    else:
        prob = 0.05

    return rng.random() < prob


def simpan_slot_idempoten(
    session: Session,
    slot_dt: datetime,
    baris_ruang: Sequence[tuple[int, bool]],
) -> int:
    """Simpan atau perbarui occupancy_logs untuk satu slot secara idempoten."""
    if not baris_ruang:
        return 0

    room_ids = [room_id for room_id, _ in baris_ruang]
    existing_by_room = {
        row.room_id: row
        for row in session.query(OccupancyLog)
        .filter(
            OccupancyLog.slot_mulai == slot_dt,
            OccupancyLog.room_id.in_(room_ids),
        )
        .all()
    }

    for room_id, is_occupied in baris_ruang:
        existing = existing_by_room.get(room_id)
        if existing is not None:
            existing.is_occupied = is_occupied
            existing.source = "dummy"
        else:
            session.add(
                OccupancyLog(
                    room_id=room_id,
                    slot_mulai=slot_dt,
                    is_occupied=is_occupied,
                    source="dummy",
                )
            )

    session.commit()
    return len(baris_ruang)


def jalankan_simulasi_berjalan(
    session: Session,
    tanggal: date,
    slot_awal: time,
    seed: int = DEFAULT_SEED,
    jumlah_slot: int = 1,
    jeda_detik: float = 0.0,
) -> dict[str, object]:
    """Jalankan simulasi okupansi berjalan dan kembalikan ringkasan metrik."""
    mulai_perf = time_module.perf_counter()
    slot_list = daftar_slot_berjalan(tanggal, slot_awal, jumlah_slot)

    if not slot_list:
        return {
            "tanggal": tanggal.isoformat(),
            "slot_diproses": [],
            "slot_diabaikan": True,
            "jumlah_baris": 0,
            "durasi_tulis_ms": round((time_module.perf_counter() - mulai_perf) * 1000, 2),
        }

    rooms = session.query(Room).order_by(Room.id).all()
    schedules_hari = [
        s
        for s in session.query(Schedule).all()
        if matches_day_of_week(s.hari, tanggal.weekday())
    ]

    total_baris = 0
    slot_diproses: list[str] = []

    for indeks, slot_dt in enumerate(slot_list):
        if indeks > 0 and jeda_detik > 0:
            time_module.sleep(jeda_detik)

        baris_ruang = [
            (room.id, tentukan_okupansi_slot(room, slot_dt, schedules_hari, seed))
            for room in rooms
        ]
        total_baris += simpan_slot_idempoten(session, slot_dt, baris_ruang)
        slot_diproses.append(slot_dt.strftime("%Y-%m-%d %H:%M:%S"))

    durasi_ms = round((time_module.perf_counter() - mulai_perf) * 1000, 2)

    return {
        "tanggal": tanggal.isoformat(),
        "slot_diproses": slot_diproses,
        "slot_diabaikan": False,
        "jumlah_baris": total_baris,
        "durasi_tulis_ms": durasi_ms,
    }


def _parse_args(argv: Sequence[str] | None = None) -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description="Simulasi okupansi berjalan per slot 10 menit untuk NFR-01 (SS3-13).",
    )
    parser.add_argument("--tanggal", type=str, default=None, help="Tanggal WIB YYYY-MM-DD")
    parser.add_argument("--slot", type=str, default=None, help="Slot 10 menit WIB HH:MM")
    parser.add_argument("--seed", type=int, default=DEFAULT_SEED, help="Seed deterministik")
    parser.add_argument("--jumlah-slot", type=int, default=1, help="Jumlah slot berurutan (mode streaming)")
    parser.add_argument("--jeda-detik", type=float, default=0.0, help="Jeda antar-slot dalam detik")
    parser.add_argument("--set", dest="target_set", choices=["dev", "test"], default=None)
    parser.add_argument("--database", type=str, default=None, help="Override nama database target")
    parser.add_argument("--allow-any-database", action="store_true", help="Izinkan menulis ke DB selain dev/test")
    return parser.parse_args(argv)


def main(argv: Sequence[str] | None = None) -> int:
    args = _parse_args(argv)
    default_tanggal, default_slot = bulatkan_slot_wib()

    tanggal = date.fromisoformat(args.tanggal) if args.tanggal else default_tanggal
    if args.slot:
        jam_str, menit_str = args.slot.split(":", 1)
        slot_awal = time(int(jam_str), int(menit_str))
    else:
        slot_awal = default_slot

    db_url, _ = resolve_database_url(
        target_set=args.target_set,
        allow_any_database=args.allow_any_database,
        override_db_name=args.database,
    )
    engine, session_factory = create_db_session_factory(db_url)

    try:
        with session_factory() as session:
            hasil = jalankan_simulasi_berjalan(
                session=session,
                tanggal=tanggal,
                slot_awal=slot_awal,
                seed=args.seed,
                jumlah_slot=args.jumlah_slot,
                jeda_detik=args.jeda_detik,
            )
    finally:
        engine.dispose()

    print(json.dumps(hasil, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    sys.exit(main())
