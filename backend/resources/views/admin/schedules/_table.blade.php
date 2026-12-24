<div class="overflow-hidden rounded-panel border border-line bg-surface shadow-xs">
    {{-- Tabel Desktop & Tablet --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="min-w-full text-left text-sm divide-y divide-line">
            <thead class="bg-paper text-ink">
                <tr>
                    <th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider">Ruangan</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider">Hari</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider">Jam</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider">Mata kuliah</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider">Kelas</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line bg-surface">
                @forelse ($schedules as $schedule)
                    <tr
                        class="group cursor-pointer hover:bg-paper/60 transition-colors"
                        data-schedule-row="{{ $schedule->id }}"
                        @click="handleRowClick($event, $el)"
                    >
                        <td class="px-5 py-3.5 font-semibold text-ink whitespace-nowrap">{{ $schedule->room?->nama_ruangan ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-ink/80 whitespace-nowrap">{{ $schedule->hari }}</td>
                        <td class="px-5 py-3.5 text-ink/80 tabular-nums whitespace-nowrap">{{ substr($schedule->jam_mulai, 0, 5) }} - {{ substr($schedule->jam_selesai, 0, 5) }}</td>
                        <td class="px-5 py-3.5 text-ink">
                            <button
                                type="button"
                                class="inline-flex min-h-[44px] items-center text-left font-medium text-ink hover:text-primary hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] focus-visible:ring-offset-2 rounded-[6px]"
                                @click.stop="openDetailById({{ $schedule->id }})"
                            >
                                {{ $schedule->mata_kuliah }}
                            </button>
                            @if ($schedule->isOverride())
                                <span class="ml-1.5 inline-flex items-center rounded-[4px] border border-warn-text/30 bg-warn-bg px-1.5 py-0.5 text-[11px] font-medium text-warn-text align-middle">
                                    Dikoreksi
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-ink/80 whitespace-nowrap">{{ $schedule->kelas ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-2" data-row-actions>
                                <button
                                    type="button"
                                    aria-label="Lihat detail jadwal {{ $schedule->mata_kuliah }}"
                                    data-tooltip="Lihat detail"
                                    @click.stop="openDetailById({{ $schedule->id }})"
                                    @mouseenter="showTooltip($event, 'Lihat detail')"
                                    @mouseleave="hideTooltip()"
                                    @focus="showTooltip($event, 'Lihat detail')"
                                    @blur="hideTooltip()"
                                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-[#D9CBC2] bg-white text-[#112250] hover:bg-[#F5F0E9] hover:border-[#3C507D] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] focus-visible:ring-offset-2 transition-colors"
                                >
                                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </button>

                                <button
                                    type="button"
                                    aria-label="Ubah jadwal {{ $schedule->mata_kuliah }}"
                                    data-tooltip="Ubah"
                                    @click.stop="openEditById({{ $schedule->id }})"
                                    @mouseenter="showTooltip($event, 'Ubah')"
                                    @mouseleave="hideTooltip()"
                                    @focus="showTooltip($event, 'Ubah')"
                                    @blur="hideTooltip()"
                                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-[#D9CBC2] bg-white text-[#3C507D] hover:bg-[#F5F0E9] hover:text-[#112250] hover:border-[#3C507D] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] focus-visible:ring-offset-2 transition-colors"
                                >
                                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 7.125L16.862 4.487M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                    </svg>
                                </button>

                                <button
                                    type="button"
                                    data-row-action="delete"
                                    data-row-id="{{ $schedule->id }}"
                                    aria-label="Hapus jadwal {{ $schedule->mata_kuliah }}"
                                    data-tooltip="Hapus"
                                    @click.stop="openDeleteConfirm({{ $schedule->id }})"
                                    @mouseenter="showTooltip($event, 'Hapus')"
                                    @mouseleave="hideTooltip()"
                                    @focus="showTooltip($event, 'Hapus')"
                                    @blur="hideTooltip()"
                                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-[#D9CBC2] bg-white text-[#8C1D18] hover:bg-[#F9E1DF] hover:border-[#B3261E]/50 hover:text-[#B3261E] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#B3261E] focus-visible:ring-offset-2 transition-colors"
                                >
                                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center">
                            @if (($cari ?? '') !== '' || ($roomIdFilter ?? null) !== null || ($hariFilter ?? '') !== '')
                                <p class="text-sm font-medium text-ink">Tidak ada jadwal yang cocok dengan filter.</p>
                                <p class="text-xs text-ink/60 mt-1">Ubah kata pencarian atau atur ulang filter ruangan dan hari.</p>
                            @else
                                <p class="text-sm font-medium text-ink">Belum ada jadwal.</p>
                                <p class="text-xs text-ink/60 mt-1">Tambahkan jadwal perkuliahan untuk mulai menghitung utilisasi ruangan.</p>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Kartu Responsif Mobile (< 768px) --}}
    <div class="divide-y divide-line md:hidden">
        @forelse ($schedules as $schedule)
            <article class="p-4 space-y-3 bg-surface">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <button
                            type="button"
                            class="text-left font-display text-base font-semibold text-ink hover:text-primary hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] rounded-[4px] min-h-[44px] inline-flex items-center"
                            @click.stop="openDetailById({{ $schedule->id }})"
                        >
                            {{ $schedule->mata_kuliah }}
                        </button>
                        <p class="text-xs text-muted tabular-nums">
                            {{ $schedule->room?->nama_ruangan ?? '-' }} &middot; {{ $schedule->hari }} &middot; {{ substr($schedule->jam_mulai, 0, 5) }} - {{ substr($schedule->jam_selesai, 0, 5) }}
                        </p>
                    </div>
                    @if ($schedule->isOverride())
                        <span class="shrink-0 inline-flex items-center rounded-[4px] border border-warn-text/30 bg-warn-bg px-2 py-0.5 text-[11px] font-medium text-warn-text">
                            Dikoreksi
                        </span>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-3 pt-1">
                    <span class="text-xs font-medium text-ink/80">
                        Kelas: {{ $schedule->kelas ?? '-' }}
                    </span>
                    <div class="inline-flex items-center gap-2" data-row-actions>
                        <button
                            type="button"
                            aria-label="Lihat detail jadwal {{ $schedule->mata_kuliah }}"
                            @click.stop="openDetailById({{ $schedule->id }})"
                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-[#D9CBC2] bg-white text-[#112250] hover:bg-[#F5F0E9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
                        >
                            <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            aria-label="Ubah jadwal {{ $schedule->mata_kuliah }}"
                            @click.stop="openEditById({{ $schedule->id }})"
                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-[#D9CBC2] bg-white text-[#3C507D] hover:bg-[#F5F0E9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
                        >
                            <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 7.125L16.862 4.487M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            data-row-action="delete"
                            data-row-id="{{ $schedule->id }}"
                            aria-label="Hapus jadwal {{ $schedule->mata_kuliah }}"
                            @click.stop="openDeleteConfirm({{ $schedule->id }})"
                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-[#D9CBC2] bg-white text-[#8C1D18] hover:bg-[#F9E1DF] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#B3261E]"
                        >
                            <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                        </button>
                    </div>
                </div>
            </article>
        @empty
            <div class="px-5 py-10 text-center">
                @if (($cari ?? '') !== '' || ($roomIdFilter ?? null) !== null || ($hariFilter ?? '') !== '')
                    <p class="text-sm font-medium text-ink">Tidak ada jadwal yang cocok dengan filter.</p>
                    <p class="text-xs text-ink/60 mt-1">Ubah kata pencarian atau atur ulang filter ruangan dan hari.</p>
                @else
                    <p class="text-sm font-medium text-ink">Belum ada jadwal.</p>
                    <p class="text-xs text-ink/60 mt-1">Tambahkan jadwal perkuliahan untuk mulai menghitung utilisasi ruangan.</p>
                @endif
            </div>
        @endforelse
    </div>
</div>

@if ($schedules->hasPages())
    <div class="mt-4">
        {{ $schedules->links('components.pagination', ['label' => 'jadwal']) }}
    </div>
@endif

@include('admin.schedules._data_json')
