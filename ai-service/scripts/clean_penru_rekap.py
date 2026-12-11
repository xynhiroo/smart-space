"""Pembersih dan normalisasi data rekap peminjaman ruangan PENRU (FR-13, NFR-04)."""

from __future__ import annotations

import argparse
from collections import Counter
from datetime import date, datetime, time
import glob
import json
from pathlib import Path
import re
from typing import Any

import openpyxl

REPO_ROOT = Path(__file__).resolve().parents[2]
DEFAULT_INPUT_GLOB = str(REPO_ROOT / "ai-service" / "data" / "raw" / "rekap_peminjaman_ruangan_*.xlsx")
DEFAULT_OUTPUT_PATH = REPO_ROOT / "backend" / "storage" / "app" / "penru" / "penru_clean.json"

TARGET_ROOMS: frozenset[str] = frozenset({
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
})

ROOM_ALIAS_MAP: dict[str, str] = {
    "GU.604": "GU 604",
    "GU 604": "GU 604",
    "GU.701": "GU 701",
    "GU 701": "GU 701",
    "GU.702": "GU 702",
    "GU 702": "GU 702",
    "GU.704": "GU 704",
    "GU 704": "GU 704",
    "GU.705": "GU 705",
    "GU 705": "GU 705",
    "GU.706": "GU 706",
    "GU 706": "GU 706",
    "GU.707": "GU 707",
    "GU 707": "GU 707",
    "GU.805": "GU 805",
    "GU 805": "GU 805",
    "TA.X.3": "TA 10.3",
    "TA X.3": "TA 10.3",
    "TA.10.3": "TA 10.3",
    "TA 10.3": "TA 10.3",
    "TA.XI.5B": "TA 11.5A",
    "TA XI.5B": "TA 11.5A",
    "TA.11.5B": "TA 11.5A",
    "TA 11.5B": "TA 11.5A",
    "TA.XI.5A": "TA 11.5A",
    "TA.11.5A": "TA 11.5A",
    "TA 11.5A": "TA 11.5A",
}

ALLOWED_PENRU_KEYS: frozenset[str] = frozenset({
    "kode_peminjaman",
    "tanggal",
    "room_code",
    "jam_mulai",
    "jam_selesai",
    "status_peminjaman",
    "keperluan",
})


def normalize_penru_room_code(raw_code: Any) -> str | None:
    """Normalisasi kode ruangan PENRU ke salah satu dari 10 ruang fisik Prodi IF."""
    if raw_code is None:
        return None
    cleaned = re.sub(r"\s+", " ", str(raw_code).replace("\xa0", " ").strip()).upper()
    if not cleaned:
        return None
    mapped = ROOM_ALIAS_MAP.get(cleaned)
    if mapped in TARGET_ROOMS:
        return mapped
    return None


def normalize_penru_time(raw_time: Any) -> str:
    """Konversi jam bertitik atau waktu Excel menjadi format HH:MM:SS."""
    if isinstance(raw_time, datetime):
        return raw_time.strftime("%H:%M:%S")
    if isinstance(raw_time, time):
        return raw_time.strftime("%H:%M:%S")

    text = str(raw_time or "").replace("\xa0", " ").strip().replace(".", ":")
    match = re.match(r"^(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?$", text)
    if not match:
        raise ValueError(f"Format waktu PENRU tidak valid: {raw_time!r}")

    hour, minute, second = int(match.group(1)), int(match.group(2)), int(match.group(3) or 0)
    return f"{hour:02d}:{minute:02d}:{second:02d}"


def normalize_penru_date(raw_date: Any) -> str:
    """Normalisasi tanggal menjadi YYYY-MM-DD."""
    if isinstance(raw_date, datetime):
        return raw_date.strftime("%Y-%m-%d")
    if isinstance(raw_date, date):
        return raw_date.strftime("%Y-%m-%d")

    text = str(raw_date or "").strip()
    for fmt in ("%Y-%m-%d", "%d/%m/%Y", "%d-%m-%Y", "%Y/%m/%d"):
        try:
            return datetime.strptime(text, fmt).strftime("%Y-%m-%d")
        except ValueError:
            continue
    raise ValueError(f"Format tanggal PENRU tidak valid: {raw_date!r}")


def is_valid_penru_status(status: Any) -> bool:
    """Tandai transaksi sah jika Selesai atau disetujui PIC; abaikan Expired/Menunggu."""
    text = str(status or "").strip().lower()
    if not text:
        return False
    if "expired" in text or "menunggu" in text or "tolak" in text or "batal" in text:
        return False
    return text == "selesai" or "disetujui" in text


def _clean_text(value: Any) -> str:
    if value is None:
        return ""
    return re.sub(r"\s+", " ", str(value).replace("\xa0", " ").strip())


def clean_penru_workbook(input_path: Path) -> list[dict[str, str]]:
    """Membaca workbook PENRU dan mengembalikan daftar transaksi bersih bebas PII."""
    wb = openpyxl.load_workbook(input_path, data_only=True, read_only=True)
    ws = wb[wb.sheetnames[0]]
    rows_iter = ws.iter_rows(values_only=True)

    try:
        header_row = next(rows_iter)
    except StopIteration:
        return []

    headers = {_clean_text(col).lower(): idx for idx, col in enumerate(header_row) if col is not None}

    def get_col(row: tuple[Any, ...], *candidates: str) -> Any:
        for name in candidates:
            idx = headers.get(name.lower())
            if idx is not None and idx < len(row):
                return row[idx]
        return None

    cleaned_records: list[dict[str, str]] = []
    for row in rows_iter:
        if not row or all(cell is None for cell in row):
            continue

        status_raw = _clean_text(get_col(row, "Status Peminjaman", "status_peminjaman", "Status"))
        if not is_valid_penru_status(status_raw):
            continue

        room_code = normalize_penru_room_code(get_col(row, "Kode Ruangan", "room_code", "Ruangan"))
        if room_code is None:
            continue

        kode_peminjaman = _clean_text(get_col(row, "ID Peminjaman", "kode_peminjaman", "Kode Peminjaman"))
        if not kode_peminjaman:
            continue

        keperluan = _clean_text(get_col(row, "Keperluan Peminjaman", "keperluan", "Jenis Kegiatan")) or "Peminjaman Ruangan"

        record = {
            "kode_peminjaman": kode_peminjaman,
            "tanggal": normalize_penru_date(get_col(row, "Tanggal", "tanggal")),
            "room_code": room_code,
            "jam_mulai": normalize_penru_time(get_col(row, "Jam Mulai", "jam_mulai")),
            "jam_selesai": normalize_penru_time(get_col(row, "Jam Selesai", "jam_selesai")),
            "status_peminjaman": status_raw,
            "keperluan": keperluan,
        }
        cleaned_records.append(record)

    wb.close()
    cleaned_records.sort(key=lambda r: (r["tanggal"], r["room_code"], r["jam_mulai"], r["kode_peminjaman"]))
    return cleaned_records


def resolve_input_files(input_arg: str | None) -> list[Path]:
    """Menentukan daftar file Excel input dari argumen --input atau pola default."""
    pattern = input_arg or DEFAULT_INPUT_GLOB
    matched = sorted(Path(p) for p in glob.glob(pattern))
    if matched:
        return matched
    candidate = Path(pattern)
    if candidate.is_file():
        return [candidate]
    raise FileNotFoundError(f"Tidak ditemukan berkas rekap PENRU yang cocok dengan: {pattern}")


def main() -> None:
    parser = argparse.ArgumentParser(description="Bersihkan & normalisasi data rekap PENRU (bebas PII).")
    parser.add_argument("--input", default=None, help="Path atau glob berkas Excel PENRU.")
    parser.add_argument("--output", default=str(DEFAULT_OUTPUT_PATH), help="Path berkas JSON keluaran.")
    args = parser.parse_args()

    input_files = resolve_input_files(args.input)
    all_records: list[dict[str, str]] = []
    for path in input_files:
        all_records.extend(clean_penru_workbook(path))

    output_path = Path(args.output)
    output_path.parent.mkdir(parents=True, exist_ok=True)
    output_path.write_text(json.dumps(all_records, indent=2, ensure_ascii=False), encoding="utf-8")

    counts_by_room = Counter(rec["room_code"] for rec in all_records)
    print(f"File input diproses : {len(input_files)}")
    print(f"Total transaksi sah : {len(all_records)}")
    print("Ringkasan transaksi bersih per ruangan:")
    for room in sorted(TARGET_ROOMS):
        print(f"  - {room}: {counts_by_room.get(room, 0)}")
    print(f"Output tersimpan di : {output_path}")


if __name__ == "__main__":
    main()

