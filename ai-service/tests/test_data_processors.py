"""Unit tests for PENRU cleaner and 2025/2026 schedule parser (Tugas 1 & 3)."""

from pathlib import Path
import openpyxl
import pytest

from scripts.clean_penru_rekap import (
    ALLOWED_PENRU_KEYS,
    TARGET_ROOMS,
    clean_penru_workbook,
    is_valid_penru_status,
    normalize_penru_room_code,
    normalize_penru_time,
)
from scripts.parse_jadwal_2526 import (
    PRODI_SHEETS,
    deduplicate_schedule_rows,
    extract_schedule_from_workbook,
    normalize_hari,
    normalize_jadwal_room_codes,
)


class TestPenruCleaner:
    @pytest.mark.parametrize(
        ("raw_code", "expected"),
        [
            ("GU.604", "GU 604"),
            ("GU.701", "GU 701"),
            ("GU.702", "GU 702"),
            ("GU.704", "GU 704"),
            ("GU.705", "GU 705"),
            ("GU.706", "GU 706"),
            ("GU.707", "GU 707"),
            ("GU.805", "GU 805"),
            ("TA.X.3", "TA 10.3"),
            ("TA.XI.5B", "TA 11.5A"),
            ("GU 706", "GU 706"),
            ("TA 10.3", "TA 10.3"),
            ("GU.601", None),
            ("BQ.12", None),
            ("Online", None),
            ("", None),
        ],
    )
    def test_normalize_penru_room_code(self, raw_code: str, expected: str | None) -> None:
        assert normalize_penru_room_code(raw_code) == expected

    @pytest.mark.parametrize(
        ("raw_time", "expected"),
        [
            ("07.50", "07:50:00"),
            ("18.00", "18:00:00"),
            ("7.5", "07:05:00"),
            ("08:40", "08:40:00"),
            ("09:30:00", "09:30:00"),
        ],
    )
    def test_normalize_penru_time(self, raw_time: str, expected: str) -> None:
        assert normalize_penru_time(raw_time) == expected

    @pytest.mark.parametrize(
        ("status", "expected"),
        [
            ("Selesai", True),
            ("selesai", True),
            ("Disetujui PIC", True),
            ("Disetujui PIC Ruangan", True),
            ("Peminjaman Expired", False),
            ("Menunggu Persetujuan PIC Ruangan", False),
            ("Ditolak", False),
            ("", False),
        ],
    )
    def test_is_valid_penru_status(self, status: str, expected: bool) -> None:
        assert is_valid_penru_status(status) is expected

    def test_clean_penru_workbook_strips_pii_and_filters_rows(self, tmp_path: Path) -> None:
        wb = openpyxl.Workbook()
        ws = wb.active
        ws.title = "Rekap Peminjaman"
        ws.append([
            "ID Peminjaman",
            "Tanggal",
            "Kode Ruangan",
            "Jam Mulai",
            "Jam Selesai",
            "Status Peminjaman",
            "Keperluan Peminjaman",
            "Nama Peminjam",
            "NIM/NIK Peminjam",
            "Daftar Pengguna Ruangan",
        ])
        ws.append([
            11738,
            "2026-08-31",
            "GU.706",
            "07.50",
            "18.00",
            "Selesai",
            "Persiapan Lomba KMIPN",
            "Budi Santoso",
            "3312401111",
            "[1] 3312401111 - Budi Santoso",
        ])
        ws.append([
            11739,
            "2026-09-01",
            "TA.XI.5B",
            "18.00",
            "20.00",
            "Disetujui PIC Ruangan",
            "Rapat Proyek",
            "Ani Wijaya",
            "3312401112",
            "[1] 3312401112 - Ani Wijaya",
        ])
        ws.append([
            11740,
            "2026-09-02",
            "GU.706",
            "08.00",
            "10.00",
            "Peminjaman Expired",
            "Latihan",
            "Citra",
            "3312401113",
            "Citra",
        ])
        ws.append([
            11741,
            "2026-09-02",
            "GU.999",
            "08.00",
            "10.00",
            "Selesai",
            "Di luar prodi",
            "Dedi",
            "3312401114",
            "Dedi",
        ])

        xlsx_path = tmp_path / "rekap_test.xlsx"
        wb.save(xlsx_path)

        records = clean_penru_workbook(xlsx_path)
        assert len(records) == 2

        for rec in records:
            assert set(rec.keys()) == ALLOWED_PENRU_KEYS
            assert rec["room_code"] in TARGET_ROOMS
            serialized = str(rec)
            assert "Budi" not in serialized
            assert "3312401111" not in serialized
            assert "Ani" not in serialized

        assert records[0]["kode_peminjaman"] == "11738"
        assert records[0]["room_code"] == "GU 706"
        assert records[0]["jam_mulai"] == "07:50:00"
        assert records[0]["jam_selesai"] == "18:00:00"
        assert records[1]["room_code"] == "TA 11.5A"


class TestJadwalParser2526:
    def test_prodi_sheets_exclude_master_and_fet(self) -> None:
        assert PRODI_SHEETS == ("TP", "TRPL", "RKS", "AN", "GM", "TRM", "IF")
        assert "Master" not in PRODI_SHEETS
        assert "Jadwal fet" not in PRODI_SHEETS

    @pytest.mark.parametrize(
        ("raw_room", "expected"),
        [
            ("GU 701", ["GU 701"]),
            ("GU.705", ["GU 705"]),
            ("TA.10.3", ["TA 10.3"]),
            ("TA.X.3", ["TA 10.3"]),
            ("TA 11.5B", ["TA 11.5A"]),
            ("TA.XI.5B", ["TA 11.5A"]),
            ("GU 702 / Online", ["GU 702"]),
            ("GU 701 & TA.10.3", ["GU 701", "TA 10.3"]),
            ("Online", []),
            ("BQ.12", []),
            ("TA 10.4", []),
        ],
    )
    def test_normalize_jadwal_room_codes(self, raw_room: str, expected: list[str]) -> None:
        assert normalize_jadwal_room_codes(raw_room) == expected

    @pytest.mark.parametrize(
        ("raw_hari", "expected"),
        [
            ("Senin", "Senin"),
            ("selasa", "Selasa"),
            ("Jumat", "Jum'at"),
            ("Jum'at", "Jum'at"),
            ("Jum`at", "Jum'at"),
        ],
    )
    def test_normalize_hari(self, raw_hari: str, expected: str) -> None:
        assert normalize_hari(raw_hari) == expected

    def test_extract_schedule_ignores_master_and_online_and_deduplicates(self, tmp_path: Path) -> None:
        wb = openpyxl.Workbook()
        # Master sheet that must be ignored
        ws_master = wb.active
        ws_master.title = "Master"
        ws_master.append(["Hari", "Jam", "IF 1A", None, None])
        ws_master.append([None, None, "Makul", "Dos", "Ruang"])
        ws_master.append(["Senin", "07:50-08:40", "LAMA-Mata Kuliah Ganjil", "AA", "GU 701"])

        # Jadwal fet sheet that must also be ignored
        ws_fet = wb.create_sheet("Jadwal fet")
        ws_fet.append(["Hari", "Jam", "IF 1A", None, None])
        ws_fet.append([None, None, "Makul", "Dos", "Ruang"])
        ws_fet.append(["Senin", "07:50-08:40", "FET-Lama", "BB", "GU 702"])

        # Valid Prodi sheet IF
        ws_if = wb.create_sheet("IF")
        ws_if.append(["Hari", "Jam", "JADWAL KULIAH"])
        ws_if.append([None, None, "IF 2A", None, None, "IF 2B", None, None])
        ws_if.append([None, None, "Makul", "Dos", "Ruang", "Makul", "Dos", "Ruang"])
        ws_if.append(["Senin", "18:00-18:50", "IF210-Web", "HT", "Online", "IF211-Basis Data", "HW", "TA 11.5B"])
        ws_if.append([None, "18:50-19:40", "IF212-PBO", "DW", "GU 701 / Online", "IF211-Basis Data", "HW", "TA.10.3"])
        # Duplicate row in same sheet/slot
        ws_if.append(["Senin", "18:00-18:50", None, None, None, "IF211-Basis Data", "HW", "TA 11.5B"])

        xlsx_path = tmp_path / "jadwal_test.xlsx"
        wb.save(xlsx_path)

        rows = extract_schedule_from_workbook(
            xlsx_path,
            semester="genap",
            sesi="malam",
            tahun_ajaran="2025/2026",
        )
        deduped = deduplicate_schedule_rows(rows)

        # Master & Jadwal fet ignored; Online ignored; duplicate removed -> 3 rows
        assert len(deduped) == 3
        courses = {r["mata_kuliah"] for r in deduped}
        assert "LAMA-Mata Kuliah Ganjil" not in courses
        assert "FET-Lama" not in courses
        assert {r["ruang"] for r in deduped} == {"TA 11.5A", "GU 701", "TA 10.3"}

