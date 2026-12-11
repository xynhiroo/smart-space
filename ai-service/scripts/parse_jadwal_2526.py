"""Ekstraksi dan normalisasi 4 berkas jadwal kuliah TA 2025/2026."""

from __future__ import annotations

import argparse
from collections import Counter
import csv
from pathlib import Path
import re
from typing import Any

import openpyxl

REPO_ROOT = Path(__file__).resolve().parents[2]
DEFAULT_RAW_DIR = REPO_ROOT / "ai-service" / "data" / "raw"
DEFAULT_OUTPUT_CSV = REPO_ROOT / "ai-service" / "data" / "processed" / "jadwal_2526_clean.csv"

PRODI_SHEETS: tuple[str, ...] = ("TP", "TRPL", "RKS", "AN", "GM", "TRM", "IF")

TARGET_FILES: tuple[dict[str, str], ...] = (
    {
        "filename": "Reguler Pagi - Jadwal Kuliah Ganjil 2526 v1.xlsx",
        "semester": "ganjil",
        "sesi": "pagi",
    },
    {
        "filename": "Reguler Malam - Jadwal Kuliah Ganjil 2526 v1.xlsx",
        "semester": "ganjil",
        "sesi": "malam",
    },
    {
        "filename": "Reguler Pagi - Jadwal Kuliah Genap 2526 (Done).xlsx",
        "semester": "genap",
        "sesi": "pagi",
    },
    {
        "filename": "Reguler Malam - Jadwal Kuliah Genap 2526.xlsx",
        "semester": "genap",
        "sesi": "malam",
    },
)

TARGET_ROOMS: tuple[str, ...] = (
    "GU 604",
    "GU 701",
    "GU 702",
    "GU 704",
    "GU 705",
    "GU 706",
    "GU 707",
    "GU 805",
    "TA 10.3",
    "TA 11.5A",
)

CSV_COLUMNS: tuple[str, ...] = (
    "tahun_ajaran",
    "semester",
    "sesi",
    "prodi",
    "hari",
    "jam_mulai",
    "jam_selesai",
    "mata_kuliah",
    "kelas",
    "ruang",
    "ruang_raw",
)

_ROOM_PATTERNS: tuple[tuple[re.Pattern[str], str], ...] = (
    (re.compile(r"\bGU[\s.]*604\b", re.IGNORECASE), "GU 604"),
    (re.compile(r"\bGU[\s.]*701\b", re.IGNORECASE), "GU 701"),
    (re.compile(r"\bGU[\s.]*702\b", re.IGNORECASE), "GU 702"),
    (re.compile(r"\bGU[\s.]*704\b", re.IGNORECASE), "GU 704"),
    (re.compile(r"\bGU[\s.]*705\b", re.IGNORECASE), "GU 705"),
    (re.compile(r"\bGU[\s.]*706\b", re.IGNORECASE), "GU 706"),
    (re.compile(r"\bGU[\s.]*707\b", re.IGNORECASE), "GU 707"),
    (re.compile(r"\bGU[\s.]*805\b", re.IGNORECASE), "GU 805"),
    (re.compile(r"\bTA[\s.]*(?:10|X)[\s.]*3\b", re.IGNORECASE), "TA 10.3"),
    (re.compile(r"\bTA[\s.]*(?:11|XI)[\s.]*5[AB]?\b", re.IGNORECASE), "TA 11.5A"),
)

_HARI_MAP: dict[str, str] = {
    "senin": "Senin",
    "selasa": "Selasa",
    "rabu": "Rabu",
    "kamis": "Kamis",
    "jumat": "Jum'at",
    "jum'at": "Jum'at",
    "jum`at": "Jum'at",
    "jum’at": "Jum'at",
}


def _clean_text(value: Any) -> str:
    if value is None:
        return ""
    return re.sub(r"\s+", " ", str(value).replace("\xa0", " ").strip())


def normalize_hari(raw_hari: Any) -> str | None:
    """Normalisasi nama hari ke Senin, Selasa, Rabu, Kamis, Jum'at."""
    cleaned = _clean_text(raw_hari).lower()
    return _HARI_MAP.get(cleaned)


def normalize_jadwal_room_codes(raw_room: Any) -> list[str]:
    """Ekstrak dan normalkan ruang target Prodi IF dari sel ruang (abaikan Online/non-target)."""
    cleaned = _clean_text(raw_room)
    if not cleaned:
        return []

    found: list[str] = []
    for pattern, canonical in _ROOM_PATTERNS:
        if pattern.search(cleaned) and canonical not in found:
            found.append(canonical)
    return found


def parse_time_range(raw_jam: Any) -> tuple[str, str] | None:
    """Parse rentang jam seperti '07:50-08:40' atau '07.50 - 08.40' ke ('HH:MM:SS', 'HH:MM:SS')."""
    cleaned = _clean_text(raw_jam).replace(".", ":").replace("–", "-").replace("—", "-")
    match = re.match(r"^(\d{1,2}):(\d{1,2})(?::\d{1,2})?\s*-\s*(\d{1,2}):(\d{1,2})(?::\d{1,2})?$", cleaned)
    if not match:
        return None
    h1, m1, h2, m2 = int(match.group(1)), int(match.group(2)), int(match.group(3)), int(match.group(4))
    return f"{h1:02d}:{m1:02d}:00", f"{h2:02d}:{m2:02d}:00"


def _detect_class_columns(rows: list[tuple[Any, ...]], header_idx: int) -> list[tuple[int, int, str]]:
    """Deteksi pasangan (kolom_makul, kolom_ruang, nama_kelas) pada baris header 'Makul'."""
    header_row = rows[header_idx]
    class_row = rows[header_idx - 1] if header_idx > 0 else ()

    columns: list[tuple[int, int, str]] = []
    for col_idx, cell in enumerate(header_row):
        if _clean_text(cell).lower() != "makul":
            continue

        ruang_col = None
        for offset in (1, 2, 3):
            if col_idx + offset < len(header_row) and _clean_text(header_row[col_idx + offset]).lower() == "ruang":
                ruang_col = col_idx + offset
                break
        if ruang_col is None:
            continue

        kelas = ""
        if col_idx < len(class_row):
            kelas = _clean_text(class_row[col_idx])
        if not kelas and header_idx > 1 and col_idx < len(rows[header_idx - 2]):
            kelas = _clean_text(rows[header_idx - 2][col_idx])

        columns.append((col_idx, ruang_col, kelas or f"Kelas-{col_idx}"))
    return columns


def extract_schedule_from_workbook(
    input_path: Path,
    *,
    semester: str,
    sesi: str,
    tahun_ajaran: str = "2025/2026",
) -> list[dict[str, str]]:
    """Ekstrak jadwal kuliah hanya dari 7 sheet Prodi pada workbook yang diberikan."""
    wb = openpyxl.load_workbook(input_path, data_only=True, read_only=True)
    sheet_map = {name.strip(): name for name in wb.sheetnames}

    extracted: list[dict[str, str]] = []
    for prodi in PRODI_SHEETS:
        actual_sheet = sheet_map.get(prodi)
        if actual_sheet is None:
            continue

        ws = wb[actual_sheet]
        rows = list(ws.iter_rows(values_only=True))

        active_cols: list[tuple[int, int, str]] = []
        current_hari = ""

        for row_idx, row in enumerate(rows):
            if not row or all(cell is None for cell in row):
                continue

            lowered_cells = [_clean_text(c).lower() for c in row[:20]]
            if "makul" in lowered_cells and "ruang" in lowered_cells:
                active_cols = _detect_class_columns(rows, row_idx)
                current_hari = ""
                continue

            if not active_cols:
                continue

            hari_candidate = normalize_hari(row[0] if len(row) > 0 else None)
            if hari_candidate:
                current_hari = hari_candidate

            if not current_hari:
                continue

            time_range = parse_time_range(row[1] if len(row) > 1 else None)
            if time_range is None:
                continue
            jam_mulai, jam_selesai = time_range

            for makul_col, ruang_col, kelas in active_cols:
                makul = _clean_text(row[makul_col]) if makul_col < len(row) else ""
                ruang_raw = _clean_text(row[ruang_col]) if ruang_col < len(row) else ""
                if not makul or not ruang_raw:
                    continue

                normalized_rooms = normalize_jadwal_room_codes(ruang_raw)
                if not normalized_rooms:
                    continue

                for ruang in normalized_rooms:
                    extracted.append({
                        "tahun_ajaran": tahun_ajaran,
                        "semester": semester,
                        "sesi": sesi,
                        "prodi": prodi,
                        "hari": current_hari,
                        "jam_mulai": jam_mulai,
                        "jam_selesai": jam_selesai,
                        "mata_kuliah": makul,
                        "kelas": kelas,
                        "ruang": ruang,
                        "ruang_raw": ruang_raw,
                    })

    wb.close()
    return extracted


def deduplicate_schedule_rows(rows: list[dict[str, str]]) -> list[dict[str, str]]:
    """Hapus duplikasi baris identik pada (semester, ruang, hari, jam_mulai, jam_selesai, mata_kuliah, kelas)."""
    seen: set[tuple[str, str, str, str, str, str, str]] = set()
    unique_rows: list[dict[str, str]] = []
    for row in rows:
        key = (
            row["semester"],
            row["ruang"],
            row["hari"],
            row["jam_mulai"],
            row["jam_selesai"],
            row["mata_kuliah"],
            row["kelas"],
        )
        if key in seen:
            continue
        seen.add(key)
        unique_rows.append(row)
    return unique_rows


def main() -> None:
    parser = argparse.ArgumentParser(description="Ekstrak & normalisasi 4 file jadwal kuliah TA 2025/2026.")
    parser.add_argument("--raw-dir", default=str(DEFAULT_RAW_DIR), help="Direktori berkas Excel mentah.")
    parser.add_argument("--output", default=str(DEFAULT_OUTPUT_CSV), help="Path berkas CSV keluaran.")
    args = parser.parse_args()

    raw_dir = Path(args.raw_dir)
    all_rows: list[dict[str, str]] = []

    for spec in TARGET_FILES:
        file_path = raw_dir / spec["filename"]
        if not file_path.is_file():
            raise FileNotFoundError(f"Berkas jadwal tidak ditemukan: {file_path}")
        all_rows.extend(
            extract_schedule_from_workbook(
                file_path,
                semester=spec["semester"],
                sesi=spec["sesi"],
            )
        )

    clean_rows = deduplicate_schedule_rows(all_rows)
    output_path = Path(args.output)
    output_path.parent.mkdir(parents=True, exist_ok=True)

    with output_path.open("w", newline="", encoding="utf-8") as fh:
        writer = csv.DictWriter(fh, fieldnames=CSV_COLUMNS)
        writer.writeheader()
        writer.writerows(clean_rows)

    by_semester = Counter(r["semester"] for r in clean_rows)
    by_sesi = Counter(r["sesi"] for r in clean_rows)
    by_room = Counter(r["ruang"] for r in clean_rows)

    print(f"Total blok sebelum deduplikasi: {len(all_rows)}")
    print(f"Total blok bersih (unik)      : {len(clean_rows)}")
    print("Statistik per semester:")
    for sem in ("ganjil", "genap"):
        print(f"  - {sem}: {by_semester.get(sem, 0)}")
    print("Statistik per sesi:")
    for sesi in ("pagi", "malam"):
        print(f"  - {sesi}: {by_sesi.get(sesi, 0)}")
    print("Statistik per ruangan:")
    for room in TARGET_ROOMS:
        print(f"  - {room}: {by_room.get(room, 0)}")
    print(f"CSV tersimpan di: {output_path}")


if __name__ == "__main__":
    main()

