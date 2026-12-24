{{-- Modal Detail Jadwal (Native <dialog>) --}}
<dialog
    id="schedule-detail-modal"
    x-ref="detailModal"
    aria-labelledby="schedule-detail-modal-title"
    @click="if ($event.target === $el) closeDetail()"
    @cancel.prevent="closeDetail()"
    class="w-[calc(100vw-1.5rem)] max-w-2xl max-h-[calc(100dvh-2rem)] overflow-y-auto p-0 rounded-[12px] border border-line bg-surface text-ink shadow-[var(--shadow-modal)] focus:outline-none backdrop:bg-[#112250]/45 backdrop:backdrop-blur-[2px]"
>
    <div class="h-0.5 w-full bg-[#E0C58F]" aria-hidden="true"></div>

    <div class="p-6 space-y-5">
        <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
            <div class="min-w-0">
                <h2
                    id="schedule-detail-modal-title"
                    class="font-display text-lg font-semibold text-ink"
                    x-text="detailSchedule ? 'Detail Jadwal: ' + detailSchedule.mata_kuliah : 'Detail Jadwal'"
                >
                    Detail Jadwal
                </h2>
                <p
                    class="text-xs text-muted mt-1 tabular-nums"
                    x-text="detailSchedule ? `${detailSchedule.room_name} · ${detailSchedule.hari}, ${detailSchedule.jam_mulai}–${detailSchedule.jam_selesai} WIB` : '-'"
                >-</p>
            </div>
            <button
                type="button"
                @click="closeDetail()"
                aria-label="Tutup detail jadwal"
                class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-[8px] text-muted hover:bg-paper hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2" x-show="detailSchedule" x-cloak>
            <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                <dt class="text-xs text-muted">Ruangan &amp; Lokasi</dt>
                <dd class="mt-0.5 font-semibold text-ink">
                    <span x-text="detailSchedule?.room_name || '-'">-</span>
                    <span class="block text-xs font-normal text-muted tabular-nums">
                        <span x-text="detailSchedule?.room_lokasi || 'Lokasi belum diisi'"></span>
                        &middot;
                        <span x-text="detailSchedule?.room_kapasitas || '-'"></span>
                    </span>
                </dd>
            </div>

            <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                <dt class="text-xs text-muted">Hari, Jam &amp; Durasi</dt>
                <dd class="mt-0.5 font-semibold text-ink tabular-nums">
                    <span x-text="detailSchedule ? `${detailSchedule.hari}, ${detailSchedule.jam_mulai}–${detailSchedule.jam_selesai} WIB` : '-'">-</span>
                    <span class="block text-xs font-normal text-muted" x-text="detailSchedule ? `${detailSchedule.durasi_menit} menit` : '-'">-</span>
                </dd>
            </div>

            <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                <dt class="text-xs text-muted">Mata Kuliah</dt>
                <dd class="mt-0.5 font-semibold text-ink" x-text="detailSchedule?.mata_kuliah || '-'">-</dd>
            </div>

            <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                <dt class="text-xs text-muted">Kelas &amp; Shift</dt>
                <dd class="mt-0.5 font-medium text-ink">
                    <span x-text="detailSchedule?.kelas || '-'">-</span>
                    &middot;
                    <span x-text="detailSchedule?.shift || '-'">-</span>
                </dd>
            </div>

            <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                <dt class="text-xs text-muted">Dosen Pengampu</dt>
                <dd class="mt-0.5 font-medium text-ink" x-text="detailSchedule?.dosen || '-'">-</dd>
            </div>

            <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                <dt class="text-xs text-muted">Sumber Data</dt>
                <dd class="mt-1">
                    <span
                        class="inline-flex items-center rounded-[4px] border px-2 py-0.5 text-xs font-medium"
                        :class="detailSchedule?.is_override ? 'border-warn-text/30 bg-warn-bg text-warn-text' : 'border-line bg-surface text-ink'"
                        x-text="detailSchedule?.sumber_label || 'Seed'"
                    >Seed</span>
                </dd>
            </div>
        </dl>

        <div class="rounded-[8px] border border-line bg-paper p-4 space-y-2" x-show="detailSchedule" x-cloak>
            <h3 class="text-xs font-semibold uppercase tracking-wider text-muted">Riwayat Perubahan</h3>
            <template x-if="detailSchedule && detailSchedule.changes && detailSchedule.changes.length > 0">
                <ul class="divide-y divide-line text-xs">
                    <template x-for="(chg, idx) in detailSchedule.changes" :key="idx">
                        <li class="py-2 flex flex-wrap items-center justify-between gap-2">
                            <span class="font-medium text-ink capitalize" x-text="`${chg.aksi} oleh ${chg.admin_nama}`"></span>
                            <span class="text-muted tabular-nums" x-text="chg.created_at"></span>
                        </li>
                    </template>
                </ul>
            </template>
            <template x-if="!detailSchedule || !detailSchedule.changes || detailSchedule.changes.length === 0">
                <p class="text-xs text-muted">Belum ada catatan perubahan manual untuk jadwal ini.</p>
            </template>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
            <div class="inline-flex items-center gap-2" x-show="detailSchedule" x-cloak>
                <button
                    type="button"
                    @click="openEdit(detailSchedule)"
                    class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-[8px] border border-[#D9CBC2] bg-white px-3.5 py-2 text-sm font-medium text-[#3C507D] hover:bg-[#F5F0E9] hover:text-[#112250] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] transition-colors"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 7.125L16.862 4.487M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                    </svg>
                    <span>Ubah</span>
                </button>
                <button
                    type="button"
                    @click="openDeleteConfirm(detailSchedule.id)"
                    class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-[8px] border border-[#D9CBC2] bg-white px-3.5 py-2 text-sm font-medium text-[#8C1D18] hover:bg-[#F9E1DF] hover:border-[#B3261E]/50 hover:text-[#B3261E] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#B3261E] transition-colors"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                    </svg>
                    <span>Hapus</span>
                </button>
            </div>

            <button
                type="button"
                @click="closeDetail()"
                class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] border border-line bg-surface px-4 py-2 text-sm font-medium text-ink hover:bg-paper focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] transition-colors"
            >
                Tutup
            </button>
        </div>
    </div>
</dialog>
