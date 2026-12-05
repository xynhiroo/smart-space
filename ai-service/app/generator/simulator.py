"""Simulasi okupansi harian per ruangan (SS1-08).

Fungsi murni simulate_room_day tanpa akses database.
Menghasilkan DayResult yang memuat observed_slots (setelah noise) dan
ground_truth_rows (dihitung dari okupansi sebenarnya sebelum noise).
"""

from __future__ import annotations

import random
from dataclasses import dataclass, field
from datetime import date, datetime, time, timedelta
from typing import Any, Iterable

from app.calendar_utils import matches_day_of_week
from app.generator.ground_truth import (
    GroundTruthRow,
    create_outside_episode_ground_truth,
    evaluate_session_ground_truth,
)
from app.generator.params import (
    SCENARIO_NAMES,
    SCENARIO_PENYEBAB,
    GeneratorParams,
)
from app.waktu_operasional import (
    JAM_BUKA_OPERASIONAL,
    JAM_JEDA,
    JAM_TUTUP_OPERASIONAL,
    MENIT_JEDA,
    MENIT_PER_SLOT,
    generate_operational_slots,
)


@dataclass(frozen=True)
class ObservedSlot:
    """Representasi satu baris pada tabel occupancy_logs."""

    room_id: int
    slot_mulai: datetime
    is_occupied: bool
    source: str = "dummy"


@dataclass(frozen=True)
class DayResult:
    """Hasil simulasi satu ruang pada satu hari."""

    room_id: int
    tanggal: date
    day_kind: str
    observed_slots: list[ObservedSlot]
    ground_truth_rows: list[GroundTruthRow]
    actual_slots: list[ObservedSlot] = field(default_factory=list)


def add_minutes_to_time(t: time, minutes: int) -> time:
    """Menambahkan menit ke objek datetime.time."""
    dt = datetime.combine(date(2000, 1, 1), t) + timedelta(minutes=minutes)
    return dt.time()


def build_operational_slots(
    start_hour: int = JAM_BUKA_OPERASIONAL,
    end_hour: int = JAM_TUTUP_OPERASIONAL,
    step_minutes: int = MENIT_PER_SLOT,
    break_hour: int = JAM_JEDA,
    break_minute: int = MENIT_JEDA,
) -> list[time]:
    """Membangun daftar slot operasional 10 menit (07.00 - 22.50), mengecualikan slot 17.00."""
    return generate_operational_slots(
        start_hour=start_hour,
        end_hour=end_hour,
        step_minutes=step_minutes,
        break_hour=break_hour,
        break_minute=break_minute,
    )


def _ambil_jadwal_harian(
    schedules: Iterable[Any],
    room_id: int,
    tanggal: date,
    day_kind: str,
) -> list[Any]:
    """Menyaring dan mengurutkan jadwal aktif untuk satu ruang pada satu tanggal."""
    if day_kind == "libur":
        return []

    active = [
        sched
        for sched in schedules
        if int(getattr(sched, "room_id")) == room_id
        and matches_day_of_week(getattr(sched, "hari"), tanggal.weekday())
    ]
    active.sort(key=lambda s: getattr(s, "jam_mulai"))
    return active


def _terapkan_skenario_sesi(
    rng: random.Random,
    scenario: str,
    session_slots: list[time],
    slot_minutes: int,
    actual_occupied: dict[time, bool],
) -> None:
    """Mengisi status okupansi aktual slot sesi sesuai skenario terpilih."""
    n_slots = len(session_slots)
    total_duration = n_slots * slot_minutes

    if scenario == "tepat_waktu":
        for t in session_slots:
            actual_occupied[t] = True
    elif scenario == "terlambat":
        valid_offsets = [o for o in (10, 20, 30, 40) if o < total_duration]
        offset = rng.choice(valid_offsets) if valid_offsets else total_duration
        empty_slots_count = offset // slot_minutes
        for idx, t in enumerate(session_slots):
            actual_occupied[t] = idx >= empty_slots_count
    elif scenario == "selesai_awal":
        valid_early = [e for e in (10, 20, 30, 40) if e < total_duration]
        early = rng.choice(valid_early) if valid_early else total_duration
        active_slots_count = max(0, n_slots - (early // slot_minutes))
        for idx, t in enumerate(session_slots):
            actual_occupied[t] = idx < active_slots_count
    elif scenario == "tidak_hadir":
        for t in session_slots:
            actual_occupied[t] = False
    elif scenario == "dipinjam_kegiatan_lain":
        portion = rng.uniform(0.60, 1.00)
        k_slots = max(1, min(n_slots, round(portion * n_slots)))
        start_idx = rng.randint(0, n_slots - k_slots)
        for idx, t in enumerate(session_slots):
            actual_occupied[t] = start_idx <= idx < start_idx + k_slots


def _simulasikan_sesi_terjadwal(
    rng: random.Random,
    active_schedules: list[Any],
    operational_slots: list[time],
    tanggal: date,
    room_id: int,
    day_kind: str,
    params: GeneratorParams,
    actual_occupied: dict[time, bool],
) -> tuple[set[time], list[GroundTruthRow]]:
    """Mensimulasikan semua sesi terjadwal pada hari itu dan membentuk baris ground truth."""
    scheduled_slot_set: set[time] = set()
    ground_truth_rows: list[GroundTruthRow] = []
    scenario_weights = params.get_scenario_weights(day_kind)

    for sched in active_schedules:
        sched_id = int(getattr(sched, "id"))
        jam_mulai = getattr(sched, "jam_mulai")
        jam_selesai = getattr(sched, "jam_selesai")

        session_slots = [t for t in operational_slots if jam_mulai <= t < jam_selesai]
        scheduled_slot_set.update(session_slots)

        if not session_slots:
            continue

        scenario = rng.choices(SCENARIO_NAMES, weights=scenario_weights, k=1)[0]
        penyebab = SCENARIO_PENYEBAB[scenario]

        _terapkan_skenario_sesi(rng, scenario, session_slots, params.slot_minutes, actual_occupied)

        menit_terpakai = sum(params.slot_minutes for t in session_slots if actual_occupied[t])
        ground_truth_rows.append(
            evaluate_session_ground_truth(
                tanggal=tanggal,
                room_id=room_id,
                schedule_id=sched_id,
                jam_mulai=jam_mulai,
                jam_selesai=jam_selesai,
                menit_terpakai=menit_terpakai,
                penyebab=penyebab,
                empty_threshold_minutes=params.empty_min_occupied_minutes,
            )
        )

    return scheduled_slot_set, ground_truth_rows


def _kumpulkan_celah_berurutan(outside_slots: list[time], slot_minutes: int) -> list[list[time]]:
    """Mengelompokkan slot di luar jadwal menjadi rangkaian celah waktu yang berurutan."""
    gaps: list[list[time]] = []
    current_gap: list[time] = []

    for t in outside_slots:
        if not current_gap or add_minutes_to_time(current_gap[-1], slot_minutes) == t:
            current_gap.append(t)
        else:
            gaps.append(current_gap)
            current_gap = [t]

    if current_gap:
        gaps.append(current_gap)
    return gaps


def _simulasikan_episode_panjang(
    rng: random.Random,
    gaps: list[list[time]],
    tanggal: date,
    room_id: int,
    room_name: str,
    day_kind: str,
    params: GeneratorParams,
    actual_occupied: dict[time, bool],
) -> GroundTruthRow | None:
    """Mensimulasikan episode pemakaian di luar jadwal (30-180 menit) bila peluang terpenuhi."""
    is_open = params.is_open_space(room_name)
    prob_long = params.prob_outside_openspace if is_open else params.prob_outside_regular
    if day_kind == "libur":
        prob_long *= params.holiday_outside_multiplier

    if rng.random() >= prob_long:
        return None

    max_gap_duration = max((len(g) * params.slot_minutes for g in gaps), default=0)
    if max_gap_duration < params.min_outside_duration:
        return None

    possible_durations = [
        d
        for d in range(
            params.min_outside_duration,
            min(params.max_outside_duration, max_gap_duration) + 1,
            params.slot_minutes,
        )
    ]
    dur = rng.choice(possible_durations)
    k_slots = dur // params.slot_minutes

    valid_placements = [
        (g, i)
        for g in gaps
        if len(g) >= k_slots
        for i in range(0, len(g) - k_slots + 1)
    ]
    if not valid_placements:
        return None

    chosen_gap, start_i = rng.choice(valid_placements)
    placed_slots = chosen_gap[start_i : start_i + k_slots]
    for t in placed_slots:
        actual_occupied[t] = True

    return create_outside_episode_ground_truth(
        tanggal=tanggal,
        room_id=room_id,
        waktu_mulai=placed_slots[0],
        waktu_selesai=add_minutes_to_time(placed_slots[-1], params.slot_minutes),
    )


def _simulasikan_episode_pendek(
    rng: random.Random,
    gaps: list[list[time]],
    params: GeneratorParams,
    actual_occupied: dict[time, bool],
) -> None:
    """Mensimulasikan episode singkat 10-20 menit (tidak masuk ground truth)."""
    if rng.random() >= params.prob_short_outside:
        return

    short_candidates: list[tuple[list[time], int, int]] = []
    for d in params.short_outside_durations:
        k_slots = d // params.slot_minutes
        for g in gaps:
            if len(g) < k_slots:
                continue
            for i in range(0, len(g) - k_slots + 1):
                segment = g[i : i + k_slots]
                if all(not actual_occupied[t] for t in segment):
                    touch_left = i > 0 and actual_occupied[g[i - 1]]
                    touch_right = i + k_slots < len(g) and actual_occupied[g[i + k_slots]]
                    if not (touch_left or touch_right):
                        short_candidates.append((g, i, k_slots))

    if short_candidates:
        chosen_gap, start_i, k_slots = rng.choice(short_candidates)
        for t in chosen_gap[start_i : start_i + k_slots]:
            actual_occupied[t] = True


def _terapkan_noise_sensor(
    rng: random.Random,
    operational_slots: list[time],
    tanggal: date,
    room_id: int,
    params: GeneratorParams,
    actual_occupied: dict[time, bool],
) -> tuple[list[ObservedSlot], list[ObservedSlot]]:
    """Membentuk daftar slot aktual (sebelum noise) dan observasi (setelah noise)."""
    actual_slots: list[ObservedSlot] = []
    observed_slots: list[ObservedSlot] = []

    for t in operational_slots:
        slot_dt = datetime.combine(tanggal, t)
        is_occ = actual_occupied[t]
        actual_slots.append(
            ObservedSlot(room_id=room_id, slot_mulai=slot_dt, is_occupied=is_occ, source="dummy")
        )

        if rng.random() < params.prob_missing_slot:
            continue

        observed_occ = not is_occ if rng.random() < params.prob_detection_error else is_occ
        observed_slots.append(
            ObservedSlot(room_id=room_id, slot_mulai=slot_dt, is_occupied=observed_occ, source="dummy")
        )

    return actual_slots, observed_slots


def simulate_room_day(
    room: Any,
    schedules: Iterable[Any],
    tanggal: date,
    day_kind: str,
    params: GeneratorParams,
    seed: int,
) -> DayResult:
    """Fungsi murni simulasi satu ruang pada satu hari.

    Aturan:
    - RNG deterministik per (seed, room_id, tanggal).
    - Hanya Senin-Jumat. Sabtu/Minggu mengembalikan DayResult kosong.
    - Slot 17.00 selalu ditiadakan (tidak pernah dibuat).
    - Pada hari libur: tidak ada sesi jadwal; hanya episode di luar jadwal.
    - Ground truth dihitung sebelum noise sensor diaplikasikan.
    """
    room_id = int(getattr(room, "id", None) or getattr(room, "room_id"))
    room_name = str(getattr(room, "nama_ruangan", ""))

    if tanggal.weekday() >= 5:
        return DayResult(
            room_id=room_id,
            tanggal=tanggal,
            day_kind=day_kind,
            observed_slots=[],
            ground_truth_rows=[],
            actual_slots=[],
        )

    rng = random.Random(f"{seed}:{room_id}:{tanggal.isoformat()}")
    operational_slots = build_operational_slots(
        start_hour=params.operational_start_hour,
        end_hour=params.operational_end_hour,
        step_minutes=params.slot_minutes,
        break_hour=params.break_hour,
        break_minute=params.break_minute,
    )
    actual_occupied: dict[time, bool] = {t: False for t in operational_slots}

    active_schedules = _ambil_jadwal_harian(schedules, room_id, tanggal, day_kind)
    scheduled_slot_set, ground_truth_rows = _simulasikan_sesi_terjadwal(
        rng, active_schedules, operational_slots, tanggal, room_id, day_kind, params, actual_occupied
    )

    outside_slots = [t for t in operational_slots if t not in scheduled_slot_set]
    gaps = _kumpulkan_celah_berurutan(outside_slots, params.slot_minutes)

    gt_episode = _simulasikan_episode_panjang(
        rng, gaps, tanggal, room_id, room_name, day_kind, params, actual_occupied
    )
    if gt_episode is not None:
        ground_truth_rows.append(gt_episode)

    _simulasikan_episode_pendek(rng, gaps, params, actual_occupied)

    actual_slots, observed_slots = _terapkan_noise_sensor(
        rng, operational_slots, tanggal, room_id, params, actual_occupied
    )

    ground_truth_rows.sort(key=lambda r: (r.waktu_mulai, r.schedule_id if r.schedule_id is not None else -1))

    return DayResult(
        room_id=room_id,
        tanggal=tanggal,
        day_kind=day_kind,
        observed_slots=observed_slots,
        ground_truth_rows=ground_truth_rows,
        actual_slots=actual_slots,
    )
