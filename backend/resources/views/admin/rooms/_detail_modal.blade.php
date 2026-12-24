{{-- Modal Detail Ruangan (SS3-14) - Native <dialog> --}}
<dialog
    id="room-detail-modal"
    x-ref="detailModal"
    aria-labelledby="room-detail-modal-title"
    @click="if ($event.target === $el) closeDetail()"
    @cancel.prevent="closeDetail()"
    class="w-full max-w-full sm:w-[calc(100vw-2rem)] sm:max-w-6xl h-[100dvh] sm:h-auto max-h-[100dvh] sm:max-h-[calc(100dvh-2rem)] m-0 sm:m-auto rounded-none sm:rounded-[12px] border-0 sm:border border-line bg-paper text-ink shadow-[var(--shadow-modal)] p-0 overflow-hidden focus:outline-none backdrop:bg-[#112250]/45 backdrop:backdrop-blur-[2px]"
>
    <div class="flex h-full max-h-[100dvh] sm:max-h-[calc(100dvh-2rem)] flex-col">
        {{-- Header Sticky --}}
        <header class="shrink-0 border-b border-line bg-surface px-4 py-4 sm:px-6 sm:py-5">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0 space-y-2">
                    <nav class="flex items-center gap-1.5 text-xs text-muted" aria-label="Breadcrumb">
                        <span>Kelola ruangan</span>
                        <span aria-hidden="true">/</span>
                        <span class="font-medium text-ink truncate" x-text="detailRoomName || '-'">-</span>
                    </nav>

                    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <h2
                            id="room-detail-modal-title"
                            class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-[28px]"
                            x-text="detailData?.room?.nama_ruangan || detailRoomName || 'Detail ruangan'"
                        >
                            Detail ruangan
                        </h2>
                        <span class="text-xs text-muted">Detail ruangan · Data simulasi</span>
                    </div>

                    {{-- Baris info ringkas: Kondisi, Kapasitas, Lokasi --}}
                    <div class="flex flex-wrap items-center gap-2 pt-0.5 text-xs">
                        <template x-if="detailData?.room?.status === 'tersedia'">
                            <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-ok-text/20 bg-ok-bg px-2.5 py-1 font-medium text-ok-text">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                                </svg>
                                <span>Tersedia</span>
                            </span>
                        </template>
                        <template x-if="detailData?.room?.status === 'tidak_tersedia'">
                            <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-bad-text/20 bg-bad-bg px-2.5 py-1 font-medium text-bad-text">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                                </svg>
                                <span>Tidak tersedia</span>
                            </span>
                        </template>

                        <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-line bg-paper px-2.5 py-1 text-ink tabular-nums">
                            <span class="text-muted">Kapasitas:</span>
                            <span class="font-semibold" x-text="detailData?.room?.kapasitas_label || '-'">-</span>
                        </span>

                        <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-line bg-paper px-2.5 py-1 text-ink">
                            <span class="text-muted">Lokasi:</span>
                            <span class="font-semibold" x-text="detailData?.room?.lokasi || '-'">-</span>
                        </span>
                    </div>
                </div>

                <div class="flex flex-col items-end gap-3 shrink-0 sm:flex-row sm:items-center">
                    {{-- 2 Tab Pemilih Periode: Minggu ini & Semester --}}
                    <div
                        class="inline-flex rounded-[8px] border border-line bg-paper p-1"
                        role="tablist"
                        aria-label="Periode detail ruangan"
                    >
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="detailPeriod === 'minggu_ini' ? 'true' : 'false'"
                            @click="setDetailPeriod('minggu_ini')"
                            class="min-h-[44px] rounded-[6px] px-3.5 text-xs font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] whitespace-nowrap"
                            :class="detailPeriod === 'minggu_ini' ? 'bg-[#112250] text-white' : 'text-ink hover:bg-surface'"
                        >
                            Minggu ini
                        </button>
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="detailPeriod === 'semester' ? 'true' : 'false'"
                            @click="setDetailPeriod('semester')"
                            class="min-h-[44px] rounded-[6px] px-3.5 text-xs font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] whitespace-nowrap"
                            :class="detailPeriod === 'semester' ? 'bg-[#112250] text-white' : 'text-ink hover:bg-surface'"
                        >
                            Semester
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="closeDetail()"
                        aria-label="Tutup detail ruangan"
                        class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-line bg-surface text-muted hover:bg-paper hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </header>

        {{-- Body Scrollable --}}
        <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-5">
            {{-- Skeleton Saat Memuat --}}
            <div x-show="detailLoading" x-cloak class="space-y-5" aria-busy="true" aria-label="Memuat detail ruangan">
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div class="lg:col-span-5 rounded-[12px] border border-line bg-surface p-5 space-y-4">
                        <div class="h-4 w-36 rounded skeleton-shimmer"></div>
                        <div class="h-10 w-28 rounded skeleton-shimmer"></div>
                        <div class="h-4 w-56 rounded skeleton-shimmer"></div>
                        <div class="grid grid-cols-3 gap-3 pt-2">
                            <div class="h-16 rounded-[8px] skeleton-shimmer"></div>
                            <div class="h-16 rounded-[8px] skeleton-shimmer"></div>
                            <div class="h-16 rounded-[8px] skeleton-shimmer"></div>
                        </div>
                    </div>
                    <div class="lg:col-span-7 rounded-[12px] border border-line bg-surface p-5 space-y-4">
                        <div class="h-4 w-44 rounded skeleton-shimmer"></div>
                        <div class="space-y-3 pt-2">
                            <div class="h-7 w-full rounded skeleton-shimmer"></div>
                            <div class="h-7 w-full rounded skeleton-shimmer"></div>
                            <div class="h-7 w-full rounded skeleton-shimmer"></div>
                            <div class="h-7 w-full rounded skeleton-shimmer"></div>
                            <div class="h-7 w-full rounded skeleton-shimmer"></div>
                        </div>
                    </div>
                </div>
                <div class="rounded-[12px] border border-line bg-surface p-5 space-y-3">
                    <div class="h-4 w-32 rounded skeleton-shimmer"></div>
                    <div class="h-10 w-full rounded skeleton-shimmer"></div>
                    <div class="h-10 w-full rounded skeleton-shimmer"></div>
                    <div class="h-10 w-full rounded skeleton-shimmer"></div>
                </div>
            </div>

            {{-- State Galat --}}
            <div
                x-show="!detailLoading && detailError"
                x-cloak
                role="alert"
                class="rounded-[12px] border border-error/30 bg-bad-bg p-6 text-sm text-bad-text space-y-3"
            >
                <p class="font-semibold" x-text="detailError"></p>
                <button
                    type="button"
                    @click="fetchDetail()"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] border border-error/40 bg-white px-4 py-2 text-sm font-medium text-bad-text hover:bg-paper focus:outline-none focus-visible:ring-2 focus-visible:ring-error"
                >
                    Coba lagi
                </button>
            </div>

            {{-- Konten Data Asli --}}
            <div x-show="!detailLoading && !detailError && detailData" x-cloak class="space-y-5">
                {{-- Baris Atas: Grid 2 Kolom --}}
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    {{-- Kiri: Kartu Utilisasi ruangan --}}
                    <section class="lg:col-span-5 rounded-[12px] border border-line bg-surface p-5 flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div>
                                <h3 class="font-display text-base font-semibold text-ink">Utilisasi ruangan</h3>
                                <p class="text-xs text-muted">Pemakaian pada periode terpilih</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 pt-1">
                                <span
                                    class="font-display text-4xl font-semibold tracking-tight text-ink tabular-nums"
                                    x-text="detailData?.utilisasi?.pct !== null && detailData?.utilisasi?.pct !== undefined ? formatDecimal(detailData.utilisasi.pct) + '%' : '-'"
                                >-</span>

                                <span
                                    class="inline-flex items-center rounded-[4px] border px-2.5 py-1 text-xs font-medium"
                                    :class="utilizationBadgeClass(detailData?.utilisasi?.kategori)"
                                    x-text="detailData?.utilisasi?.kategori_label || '-'"
                                >-</span>
                            </div>

                            <p class="text-sm text-ink/80 tabular-nums" x-text="utilizationSummaryText()"></p>
                        </div>

                        <div class="space-y-3 pt-2 border-t border-line">
                            <dl class="grid grid-cols-3 gap-2.5 text-center sm:text-left">
                                <div class="rounded-[8px] border border-line bg-paper/60 p-2.5">
                                    <dt class="text-[11px] font-medium text-muted">Minimum harian</dt>
                                    <dd
                                        class="mt-1 font-display text-base font-semibold text-ink tabular-nums"
                                        x-text="detailData?.utilisasi?.min_harian_pct !== null && detailData?.utilisasi?.min_harian_pct !== undefined ? formatDecimal(detailData.utilisasi.min_harian_pct) + '%' : '-'"
                                    >-</dd>
                                </div>
                                <div class="rounded-[8px] border border-line bg-paper/60 p-2.5">
                                    <dt class="text-[11px] font-medium text-muted">Maksimum harian</dt>
                                    <dd
                                        class="mt-1 font-display text-base font-semibold text-ink tabular-nums"
                                        x-text="detailData?.utilisasi?.max_harian_pct !== null && detailData?.utilisasi?.max_harian_pct !== undefined ? formatDecimal(detailData.utilisasi.max_harian_pct) + '%' : '-'"
                                    >-</dd>
                                </div>
                                <div class="rounded-[8px] border border-line bg-paper/60 p-2.5">
                                    <dt class="text-[11px] font-medium text-muted">Selisih jam terjadwal</dt>
                                    <dd
                                        class="mt-1 font-display text-base font-semibold text-ink tabular-nums"
                                        x-text="detailData?.utilisasi?.selisih_jam !== null && detailData?.utilisasi?.selisih_jam !== undefined ? formatDecimal(detailData.utilisasi.selisih_jam) + ' jam' : '-'"
                                    >-</dd>
                                </div>
                            </dl>

                            <p class="text-[11px] leading-relaxed text-muted">
                                Selisih jam terjadwal = jam terjadwal dikurangi jam terpakai. Tanda <span class="font-semibold text-ink">-</span> berarti belum ada sesi terjadwal pada periode ini.
                            </p>
                        </div>
                    </section>

                    {{-- Kanan: Kartu Jalur waktu per hari --}}
                    <section class="lg:col-span-7 rounded-[12px] border border-line bg-surface p-5 flex flex-col justify-between gap-4">
                        <div>
                            <h3 class="font-display text-base font-semibold text-ink">Jalur waktu per hari</h3>
                            <p class="text-xs text-muted">Senin–Jumat · Waktu dalam WIB</p>
                        </div>

                        <div class="space-y-3 overflow-x-auto">
                            <div class="min-w-[440px] space-y-2.5">
                                {{-- Penanda Skala 07, 12, 17, 22 --}}
                                <div class="grid grid-cols-[64px_1fr] items-center gap-3 text-[11px] text-muted tabular-nums">
                                    <span></span>
                                    <div class="relative h-4">
                                        <span class="absolute left-0">07</span>
                                        <span class="absolute -translate-x-1/2" style="left: 31.25%">12</span>
                                        <span class="absolute -translate-x-1/2 font-medium text-ink" style="left: 62.5%">17</span>
                                        <span class="absolute -translate-x-1/2" style="left: 93.75%">22</span>
                                    </div>
                                </div>

                                {{-- Baris Senin - Jumat --}}
                                <template x-for="dayRow in (detailData?.timeline?.days || [])" :key="dayRow.day">
                                    <div class="grid grid-cols-[64px_1fr] items-center gap-3">
                                        <span class="text-xs font-medium text-ink" x-text="dayRow.day"></span>
                                        <div class="relative h-7 rounded-[6px] border border-line/80 bg-paper/70 overflow-hidden">
                                            {{-- Garis bantu jam --}}
                                            <span class="pointer-events-none absolute inset-y-0 w-px bg-line/60" style="left: 31.25%" aria-hidden="true"></span>
                                            <span class="pointer-events-none absolute inset-y-0 w-px bg-line/60" style="left: 93.75%" aria-hidden="true"></span>

                                            {{-- Slot Jeda 17.00-17.10 WIB --}}
                                            <div
                                                class="pointer-events-none absolute inset-y-0 bg-jeda-hatch border-x border-line/80"
                                                :style="`left: ${detailData?.timeline?.break_left_pct ?? 62.5}%; width: ${detailData?.timeline?.break_width_pct ?? 1.04}%;`"
                                                title="Jeda 17.00–17.10 WIB"
                                                aria-hidden="true"
                                            ></div>

                                            {{-- Segmen Klasifikasi --}}
                                            <template x-for="(seg, idx) in dayRow.segments" :key="`${dayRow.day}-${idx}`">
                                                <div
                                                    class="absolute top-1 bottom-1 rounded-[4px] border transition-opacity"
                                                    :class="timelineSegmentClass(seg.status)"
                                                    :style="`left: ${seg.left_pct}%; width: ${seg.width_pct}%;`"
                                                    :title="`${seg.tanggal} · ${seg.mulai}–${seg.selesai} WIB · ${seg.status_label} (${seg.rule_id})`"
                                                ></div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <p class="text-[11px] text-muted pt-1">
                                    Arsiran vertikal menandai jeda <span class="tabular-nums font-medium text-ink">17.00–17.10 WIB</span>.
                                </p>
                            </div>
                        </div>

                        <template x-if="detailData && !detailData.timeline?.has_data">
                            <p class="rounded-[8px] border border-dashed border-line bg-paper/50 px-3.5 py-2.5 text-xs text-muted">
                                Data interval klasifikasi belum tersedia pada periode terpilih.
                            </p>
                        </template>

                        {{-- Legenda 3 Status (Ikon SVG + Label Teks) --}}
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line pt-3 text-xs text-ink">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="inline-flex h-4 w-4 items-center justify-center rounded-[4px] border border-ok-text/25 bg-ok-bg text-ok-text" aria-hidden="true">
                                    <svg class="h-2.5 w-2.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" /></svg>
                                </span>
                                <span>Sesuai jadwal</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="inline-flex h-4 w-4 items-center justify-center rounded-[4px] border border-warn-text/25 bg-warn-bg text-warn-text" aria-hidden="true">
                                    <svg class="h-2.5 w-2.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" /></svg>
                                </span>
                                <span>Kosong meski terjadwal</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="inline-flex h-4 w-4 items-center justify-center rounded-[4px] border border-bad-text/25 bg-bad-bg text-bad-text" aria-hidden="true">
                                    <svg class="h-2.5 w-2.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd" /></svg>
                                </span>
                                <span>Dipakai di luar jadwal</span>
                            </span>
                        </div>
                    </section>
                </div>

                {{-- Baris Bawah: Kartu Riwayat Sesi Selebar Penuh --}}
                <section class="rounded-[12px] border border-line bg-surface p-5 space-y-4">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h3 class="font-display text-base font-semibold text-ink">Riwayat sesi</h3>
                            <p class="text-xs text-muted">Rincian penggunaan dan klasifikasi aturan</p>
                        </div>

                        {{-- Chip Filter Status --}}
                        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status riwayat sesi">
                            <button
                                type="button"
                                @click="setDetailStatus('')"
                                class="min-h-[44px] rounded-[8px] border px-3 text-xs font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
                                :class="detailStatus === '' ? 'border-[#112250] bg-[#112250] text-white' : 'border-line bg-surface text-ink hover:bg-paper'"
                            >
                                Semua status
                            </button>
                            <button
                                type="button"
                                @click="setDetailStatus('sesuai_jadwal')"
                                class="min-h-[44px] rounded-[8px] border px-3 text-xs font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
                                :class="detailStatus === 'sesuai_jadwal' ? 'border-ok-text bg-ok-bg text-ok-text font-semibold' : 'border-line bg-surface text-ink hover:bg-paper'"
                            >
                                Sesuai jadwal
                            </button>
                            <button
                                type="button"
                                @click="setDetailStatus('kosong_meski_terjadwal')"
                                class="min-h-[44px] rounded-[8px] border px-3 text-xs font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
                                :class="detailStatus === 'kosong_meski_terjadwal' ? 'border-warn-text bg-warn-bg text-warn-text font-semibold' : 'border-line bg-surface text-ink hover:bg-paper'"
                            >
                                Kosong meski terjadwal
                            </button>
                            <button
                                type="button"
                                @click="setDetailStatus('dipakai_di_luar_jadwal')"
                                class="min-h-[44px] rounded-[8px] border px-3 text-xs font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
                                :class="detailStatus === 'dipakai_di_luar_jadwal' ? 'border-bad-text bg-bad-bg text-bad-text font-semibold' : 'border-line bg-surface text-ink hover:bg-paper'"
                            >
                                Dipakai di luar jadwal
                            </button>
                        </div>
                    </div>

                    {{-- Tabel Riwayat Sesi --}}
                    <div class="overflow-x-auto rounded-[8px] border border-line">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-paper text-ink border-b border-line">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Tanggal</th>
                                    <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Waktu</th>
                                    <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Mata kuliah</th>
                                    <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Status</th>
                                    <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wider whitespace-nowrap text-right">Terpakai / terjadwal (menit)</th>
                                    <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wider whitespace-nowrap text-center">Aturan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-surface">
                                <template x-if="(detailData?.history?.items || []).length === 0">
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-sm text-muted">
                                            Belum ada riwayat sesi yang cocok pada periode ini.
                                        </td>
                                    </tr>
                                </template>

                                <template x-for="item in (detailData?.history?.items || [])" :key="item.id">
                                    <tr class="hover:bg-paper/40 transition-colors">
                                        <td class="px-4 py-3 text-xs text-ink whitespace-nowrap tabular-nums" x-text="item.tanggal_label"></td>
                                        <td class="px-4 py-3 text-xs font-medium text-ink whitespace-nowrap tabular-nums" x-text="item.waktu_label + ' WIB'"></td>
                                        <td class="px-4 py-3 text-xs font-medium text-ink" x-text="item.mata_kuliah"></td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1 rounded-[4px] border px-2 py-0.5 text-xs font-medium"
                                                :class="statusBadgeClass(item.status)"
                                                x-text="item.status_label"
                                            ></span>
                                        </td>
                                        <td
                                            class="px-4 py-3 text-xs text-right font-medium text-ink whitespace-nowrap tabular-nums"
                                            x-text="formatMinutesPair(item.menit_terpakai, item.menit_terjadwal)"
                                        ></td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center rounded-[4px] border border-line bg-paper px-2 py-0.5 text-xs font-semibold text-ink tabular-nums"
                                                x-text="item.rule_id"
                                            ></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- Blok Penjelasan per Sesi (langsung dari classification_results.penjelasan) --}}
                    <div
                        x-show="(detailData?.history?.items || []).length > 0"
                        class="space-y-2"
                    >
                        <template x-for="item in (detailData?.history?.items || [])" :key="`note-${item.id}`">
                            <div class="rounded-[8px] border border-line/70 bg-[#F5F0E9] px-4 py-2.5 text-xs leading-relaxed text-ink">
                                <span class="font-semibold text-ink">Penjelasan</span>
                                <span class="text-muted tabular-nums" x-text="` (${item.tanggal_label}, ${item.waktu_label} WIB · ${item.rule_id}): `"></span>
                                <span x-text="item.penjelasan"></span>
                            </div>
                        </template>
                    </div>

                    {{-- Pagination Riwayat Sesi --}}
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-t border-line pt-3">
                        <p class="text-xs text-muted tabular-nums">
                            Halaman
                            <span class="font-semibold text-ink" x-text="detailData?.history?.pagination?.current_page ?? 1">1</span>
                            dari
                            <span class="font-semibold text-ink" x-text="detailData?.history?.pagination?.last_page ?? 1">1</span>
                        </p>

                        <div class="inline-flex items-center gap-2">
                            <button
                                type="button"
                                @click="goToDetailPage((detailData?.history?.pagination?.current_page ?? 1) - 1)"
                                :disabled="(detailData?.history?.pagination?.current_page ?? 1) <= 1"
                                aria-label="Halaman sebelumnya"
                                class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-line bg-surface text-ink hover:bg-paper disabled:opacity-40 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                                </svg>
                            </button>

                            <button
                                type="button"
                                @click="goToDetailPage((detailData?.history?.pagination?.current_page ?? 1) + 1)"
                                :disabled="(detailData?.history?.pagination?.current_page ?? 1) >= (detailData?.history?.pagination?.last_page ?? 1)"
                                aria-label="Halaman berikutnya"
                                class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-line bg-surface text-ink hover:bg-paper disabled:opacity-40 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</dialog>
