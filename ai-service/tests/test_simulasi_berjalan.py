"""Unit test untuk modul simulasi okupansi berjalan (SS3-13 / NFR-01)."""

from datetime import date, datetime, time
from zoneinfo import ZoneInfo

from app.generator.simulasi_berjalan import (
    bulatkan_slot_wib,
    daftar_slot_berjalan,
    jalankan_simulasi_berjalan,
    tentukan_okupansi_slot,
)
from app.models import OccupancyLog, Room, Schedule


def test_bulatkan_slot_wib_membulatkan_ke_bawah_kelipatan_10_menit():
    wib = ZoneInfo("Asia/Jakarta")
    dt = datetime(2026, 10, 12, 14, 27, 45, tzinfo=wib)
    tanggal, slot = bulatkan_slot_wib(dt)

    assert tanggal == date(2026, 10, 12)
    assert slot == time(14, 20)


def test_daftar_slot_berjalan_mematuhi_jam_operasional_dan_jeda_17_00():
    tgl = date(2026, 10, 12)

    # Di luar jam operasional (06:50 dan 23:00) harus diabaikan
    assert daftar_slot_berjalan(tgl, time(6, 50), jumlah_slot=1) == []
    assert daftar_slot_berjalan(tgl, time(23, 0), jumlah_slot=1) == []

    # Tepat pada jeda 17:00 harus diabaikan
    assert daftar_slot_berjalan(tgl, time(17, 0), jumlah_slot=1) == []

    # Mode streaming melewati jeda 17:00 harus melompati 17:00 -> langsung ke 17:10
    streaming = daftar_slot_berjalan(tgl, time(16, 50), jumlah_slot=3)
    assert streaming == [
        datetime(2026, 10, 12, 16, 50),
        datetime(2026, 10, 12, 17, 10),
        datetime(2026, 10, 12, 17, 20),
    ]


def test_tentukan_okupansi_slot_deterministik_dengan_seed_tetap():
    room = Room(id=1, nama_ruangan="GU 702", status="tersedia")
    slot_dt = datetime(2026, 10, 12, 8, 0)
    schedules = [
        Schedule(
            id=1,
            room_id=1,
            hari="Senin",
            jam_mulai=time(8, 0),
            jam_selesai=time(10, 0),
            mata_kuliah="Pemrograman Web",
        )
    ]

    hasil_pertama = tentukan_okupansi_slot(room, slot_dt, schedules, seed=3003)
    hasil_kedua = tentukan_okupansi_slot(room, slot_dt, schedules, seed=3003)

    assert hasil_pertama == hasil_kedua


def test_jalankan_simulasi_berjalan_idempoten_hanya_menulis_occupancy_logs(db_session):
    tgl = date(2026, 10, 12)
    slot = time(8, 0)
    slot_dt = datetime.combine(tgl, slot)

    room = Room(nama_ruangan="UJI SIMULASI NFR01", status="tersedia")
    db_session.add(room)
    db_session.commit()

    schedule = Schedule(
        room_id=room.id,
        hari="Senin",
        jam_mulai=time(8, 0),
        jam_selesai=time(10, 0),
        mata_kuliah="Basis Data Uji",
    )
    db_session.add(schedule)
    db_session.commit()

    jumlah_ruang_awal = db_session.query(Room).count()
    jumlah_jadwal_awal = db_session.query(Schedule).count()

    try:
        hasil1 = jalankan_simulasi_berjalan(db_session, tgl, slot, seed=3003, jumlah_slot=1)
        hasil2 = jalankan_simulasi_berjalan(db_session, tgl, slot, seed=3003, jumlah_slot=1)

        logs_slot = (
            db_session.query(OccupancyLog)
            .filter(OccupancyLog.room_id == room.id, OccupancyLog.slot_mulai == slot_dt)
            .all()
        )
        assert len(logs_slot) == 1
        assert logs_slot[0].source == "dummy"
        assert hasil1["jumlah_baris"] == jumlah_ruang_awal
        assert hasil2["jumlah_baris"] == jumlah_ruang_awal
        assert hasil1["durasi_tulis_ms"] < 5000

        # Master tables tetap tidak berubah
        assert db_session.query(Room).count() == jumlah_ruang_awal
        assert db_session.query(Schedule).count() == jumlah_jadwal_awal

        # Slot jeda 17:00 diabaikan tanpa menulis baris baru
        hasil_jeda = jalankan_simulasi_berjalan(db_session, tgl, time(17, 0), seed=3003, jumlah_slot=1)
        assert hasil_jeda["slot_diabaikan"] is True
        assert hasil_jeda["jumlah_baris"] == 0
    finally:
        db_session.query(OccupancyLog).filter(OccupancyLog.slot_mulai == slot_dt).delete(synchronize_session=False)
        db_session.query(Schedule).filter(Schedule.id == schedule.id).delete(synchronize_session=False)
        db_session.query(Room).filter(Room.id == room.id).delete(synchronize_session=False)
        db_session.commit()
