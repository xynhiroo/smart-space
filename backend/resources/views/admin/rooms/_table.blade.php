@php
    $roomsMap = [];
    foreach ($rooms as $room) {
        $roomsMap[$room->id] = [
            'id' => $room->id,
            'nama_ruangan' => $room->nama_ruangan,
            'kapasitas' => $room->kapasitas,
            'lokasi' => $room->lokasi ?? '',
            'status' => in_array(strtolower((string) $room->status), ['tidak tersedia', 'tidak_tersedia'], true)
                ? 'tidak tersedia'
                : 'tersedia',
            'update_url' => route('admin.rooms.update', $room),
            'detail_url' => route('admin.rooms.detail', $room),
        ];
    }
@endphp

<div class="overflow-hidden rounded-panel border border-line bg-surface shadow-xs">
    {{-- Tabel Desktop & Tablet --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="min-w-full text-left text-sm divide-y divide-line">
            <thead class="bg-paper text-ink">
                <tr>
                    <th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider">Nama ruangan</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider">Kapasitas</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider">Lokasi</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider">Kondisi ruangan</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold text-xs uppercase tracking-wider text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line bg-surface">
                @forelse ($rooms as $room)
                    <tr
                        class="group cursor-pointer hover:bg-paper/60 transition-colors"
                        data-room-row="{{ $room->id }}"
                        @click="handleRowClick($event, $el)"
                    >
                        <td class="px-5 py-3.5 font-semibold text-ink">
                            <button
                                type="button"
                                class="inline-flex min-h-[44px] items-center text-left font-semibold text-ink hover:text-primary hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] focus-visible:ring-offset-2 rounded-[6px]"
                                @click.stop="openDetailById({{ $room->id }})"
                            >
                                {{ $room->nama_ruangan }}
                            </button>
                        </td>
                        <td class="px-5 py-3.5 text-ink/80 tabular-nums whitespace-nowrap">
                            {{ $room->kapasitas ? $room->kapasitas . ' orang' : '-' }}
                        </td>
                        <td class="px-5 py-3.5 text-ink/80">
                            {{ $room->lokasi ?? '-' }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <x-status-badge :status="$room->status" />
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-2" data-row-actions>
                                <button
                                    type="button"
                                    aria-label="Lihat detail ruangan {{ $room->nama_ruangan }}"
                                    data-tooltip="Lihat detail"
                                    @click.stop="openDetailById({{ $room->id }})"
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
                                    aria-label="Ubah ruangan {{ $room->nama_ruangan }}"
                                    data-tooltip="Ubah"
                                    @click.stop="openEditById({{ $room->id }})"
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
                                    data-row-id="{{ $room->id }}"
                                    aria-label="Hapus ruangan {{ $room->nama_ruangan }}"
                                    data-tooltip="Hapus"
                                    @click.stop="openDeleteConfirm({{ $room->id }})"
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
                        <td colspan="5" class="px-5 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <svg class="w-12 h-12 text-ink/30 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                @if (($cari ?? '') !== '' || ($statusFilter ?? '') !== '')
                                    <p class="text-sm font-medium text-ink">Tidak ada ruangan yang cocok dengan filter.</p>
                                    <p class="text-xs text-ink/60 mt-1">Ubah kata pencarian atau atur ulang filter kondisi ruangan.</p>
                                @else
                                    <p class="text-sm font-medium text-ink">Belum ada ruangan.</p>
                                    <p class="text-xs text-ink/60 mt-1">Mulai tambahkan ruangan baru untuk mengaktifkan pemantauan.</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Kartu Responsif Mobile (< 768px) --}}
    <div class="divide-y divide-line md:hidden">
        @forelse ($rooms as $room)
            <article class="p-4 space-y-3 bg-surface">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <button
                            type="button"
                            class="text-left font-display text-base font-semibold text-ink hover:text-primary hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] rounded-[4px] min-h-[44px] inline-flex items-center"
                            @click.stop="openDetailById({{ $room->id }})"
                        >
                            {{ $room->nama_ruangan }}
                        </button>
                        <p class="text-xs text-muted">{{ $room->lokasi ?? '-' }}</p>
                    </div>
                    <x-status-badge :status="$room->status" size="sm" />
                </div>

                <div class="flex items-center justify-between gap-3 pt-1">
                    <span class="text-xs font-medium text-ink/80 tabular-nums">
                        Kapasitas: {{ $room->kapasitas ? $room->kapasitas . ' orang' : '-' }}
                    </span>
                    <div class="inline-flex items-center gap-2" data-row-actions>
                        <button
                            type="button"
                            aria-label="Lihat detail ruangan {{ $room->nama_ruangan }}"
                            @click.stop="openDetailById({{ $room->id }})"
                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-[#D9CBC2] bg-white text-[#112250] hover:bg-[#F5F0E9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
                        >
                            <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            aria-label="Ubah ruangan {{ $room->nama_ruangan }}"
                            @click.stop="openEditById({{ $room->id }})"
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
                            data-row-id="{{ $room->id }}"
                            aria-label="Hapus ruangan {{ $room->nama_ruangan }}"
                            @click.stop="openDeleteConfirm({{ $room->id }})"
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
                @if (($cari ?? '') !== '' || ($statusFilter ?? '') !== '')
                    <p class="text-sm font-medium text-ink">Tidak ada ruangan yang cocok dengan filter.</p>
                    <p class="text-xs text-ink/60 mt-1">Ubah kata pencarian atau atur ulang filter kondisi ruangan.</p>
                @else
                    <p class="text-sm font-medium text-ink">Belum ada ruangan.</p>
                    <p class="text-xs text-ink/60 mt-1">Mulai tambahkan ruangan baru untuk mengaktifkan pemantauan.</p>
                @endif
            </div>
        @endforelse
    </div>
</div>

@if ($rooms->hasPages())
    <div class="mt-4">
        {{ $rooms->links('components.pagination', ['label' => 'ruangan']) }}
    </div>
@endif

{{-- Data ruangan aman untuk modal Ubah & Detail (ikut diperbarui saat filter/pagination AJAX) --}}
<script type="application/json" id="rooms-data-json">@json($roomsMap)</script>

@foreach ($rooms as $room)
    <x-confirm-dialog
        :id="'delete-room-' . $room->id"
        title="Hapus Ruangan"
        :message="'Apakah Anda yakin ingin menghapus ruangan ' . $room->nama_ruangan . '? Tindakan ini tidak dapat dibatalkan.'"
        type="danger"
        confirmLabel="Hapus Ruangan"
        cancelLabel="Batal"
        :action="route('admin.rooms.destroy', $room)"
        method="DELETE"
    />
@endforeach
