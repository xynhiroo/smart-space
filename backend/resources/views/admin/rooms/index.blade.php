@extends('layouts.admin', ['title' => 'Data Ruangan'])

@section('content')
    <div class="space-y-6" x-data="{ loadingFilter: false }">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold font-display text-ink tracking-tight">Data Ruangan</h1>
                <p class="text-sm text-ink/70 mt-1">Kelola daftar master ruangan fisik perkuliahan dan laboratorium.</p>
            </div>
            <a href="{{ route('admin.rooms.create') }}" class="inline-flex items-center justify-center gap-2 rounded-kontrol bg-primary px-4 py-2.5 text-sm font-medium text-surface hover:bg-ink focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors min-h-[44px]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah ruangan
            </a>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-kontrol border border-ok-text/30 bg-ok-bg px-4 py-3 text-sm text-ok-text flex items-center gap-3">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div>
                <x-alert>
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            </div>
        @endif

        {{-- Pencarian & Filter Kondisi Ruangan --}}
        <form
            method="GET"
            action="{{ route('admin.rooms.index') }}"
            @submit="loadingFilter = true"
            class="rounded-panel border border-line bg-surface p-4 shadow-xs"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-4 sm:items-end">
                <x-input
                    label="Cari ruangan atau lokasi"
                    name="cari"
                    type="search"
                    :value="$cari ?? ''"
                    placeholder="Contoh: GU 702 atau Lantai 7"
                    autocomplete="off"
                />

                <div class="space-y-1.5">
                    <label for="filter-status-ruangan" class="block text-sm font-medium text-ink">Kondisi ruangan</label>
                    <select
                        id="filter-status-ruangan"
                        name="status"
                        class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:border-primary focus:ring-primary/20"
                    >
                        <option value="">Semua Kondisi</option>
                        <option value="tersedia" @selected(($statusFilter ?? '') === 'tersedia')>Tersedia</option>
                        <option value="tidak_tersedia" @selected(($statusFilter ?? '') === 'tidak_tersedia')>Tidak Tersedia</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2 lg:col-span-2">
                    <x-button type="submit" variant="primary" size="md" ::loading="loadingFilter">
                        Terapkan
                    </x-button>
                    @if (($cari ?? '') !== '' || ($statusFilter ?? '') !== '')
                        <a
                            href="{{ route('admin.rooms.index') }}"
                            class="inline-flex min-h-[44px] items-center rounded-kontrol px-3 text-sm font-medium text-primary hover:text-ink hover:underline"
                        >
                            Atur ulang
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div x-show="loadingFilter" style="display: none;" aria-hidden="true">
            <x-skeleton type="rooms-table" count="5" />
        </div>

        <!-- Table Card -->
        <div x-show="!loadingFilter" class="overflow-hidden rounded-panel border border-line bg-surface shadow-xs">
            <div class="overflow-x-auto">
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
                            <tr class="hover:bg-paper/50 transition-colors">
                                <td class="px-5 py-4 font-semibold text-ink">
                                    {{ $room->nama_ruangan }}
                                </td>
                                <td class="px-5 py-4 text-ink/80 tabular-nums">
                                    {{ $room->kapasitas ? $room->kapasitas . ' Kursi' : '-' }}
                                </td>
                                <td class="px-5 py-4 text-ink/80">
                                    {{ $room->lokasi ?? '-' }}
                                </td>
                                <td class="px-5 py-4">
                                    <x-status-badge :status="$room->status" />
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button
                                            type="button"
                                            onclick="document.getElementById('detail-room-{{ $room->id }}').showModal()"
                                            class="inline-flex items-center text-sm font-medium text-ink hover:text-primary focus:outline-none focus:underline px-2 min-h-[44px] min-w-[44px] justify-center"
                                        >
                                            Detail
                                        </button>
                                        <a href="{{ route('admin.rooms.edit', $room) }}" class="inline-flex items-center text-sm font-medium text-primary hover:text-ink focus:outline-none focus:underline px-2 min-h-[44px] min-w-[44px] justify-center">
                                            Ubah
                                        </a>
                                        <button
                                            type="button"
                                            onclick="document.getElementById('delete-room-{{ $room->id }}').showModal()"
                                            class="inline-flex items-center text-sm font-medium text-error hover:text-bad-text focus:outline-none focus:underline px-2 min-h-[44px] min-w-[44px] justify-center"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-12 h-12 text-ink/30 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
        </div>

        @if ($rooms->hasPages())
            <div class="mt-4">
                {{ $rooms->links() }}
            </div>
        @endif

        @foreach ($rooms as $room)
            @php
                $stat = ($statistikRuangan ?? collect())->get($room->id);
                $terbaru = ($klasifikasiTerbaru ?? collect())->get($room->id);
                $jamTerjadwal = $stat ? round(((int) $stat->total_menit_terjadwal) / 60, 1) : 0.0;
                $jamTerpakai = $stat ? round(((int) $stat->total_menit_terpakai) / 60, 1) : 0.0;
            @endphp
            <dialog
                id="detail-room-{{ $room->id }}"
                aria-labelledby="detail-room-title-{{ $room->id }}"
                onclick="if (event.target === this) this.close()"
                class="w-full max-w-xl p-0 rounded-panel border border-line bg-surface text-ink shadow-[var(--shadow-modal)] focus:outline-none backdrop:bg-ink/50"
            >
                <div class="p-6 space-y-5">
                    <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
                        <div>
                            <h2 id="detail-room-title-{{ $room->id }}" class="font-display text-lg font-semibold text-ink">
                                Detail Ruangan: {{ $room->nama_ruangan }}
                            </h2>
                            <p class="text-xs text-muted mt-0.5">Profil master ruangan dan ringkasan hasil analitik terkini.</p>
                        </div>
                        <button
                            type="button"
                            onclick="document.getElementById('detail-room-{{ $room->id }}').close()"
                            aria-label="Tutup detail ruangan"
                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] text-muted hover:bg-paper hover:text-ink"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Nama Ruangan</dt>
                            <dd class="mt-0.5 font-semibold text-ink">{{ $room->nama_ruangan }}</dd>
                        </div>
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Kapasitas</dt>
                            <dd class="mt-0.5 font-semibold text-ink tabular-nums">{{ $room->kapasitas ? $room->kapasitas . ' Kursi' : '-' }}</dd>
                        </div>
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Lokasi</dt>
                            <dd class="mt-0.5 font-medium text-ink">{{ $room->lokasi ?? '-' }}</dd>
                        </div>
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Kondisi Ruangan</dt>
                            <dd class="mt-1"><x-status-badge :status="$room->status" /></dd>
                        </div>
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Jumlah Jadwal Aktif</dt>
                            <dd class="mt-0.5 font-semibold text-ink tabular-nums">{{ $room->schedules_count ?? $room->schedulesCount() }} jadwal</dd>
                        </div>
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Total Jam Terjadwal vs Terpakai</dt>
                            <dd class="mt-0.5 font-semibold text-ink tabular-nums">
                                {{ number_format($jamTerjadwal, 1, ',', '.') }} jam / {{ number_format($jamTerpakai, 1, ',', '.') }} jam
                            </dd>
                        </div>
                    </dl>

                    <div class="rounded-[8px] border border-line bg-paper p-4 space-y-2">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-muted">Ringkasan Klasifikasi Terbaru</h3>
                        @if ($terbaru)
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-status-badge :status="$terbaru->status" />
                                <span class="text-xs text-muted tabular-nums">
                                    {{ $terbaru->tanggal }} &middot; {{ substr($terbaru->waktu_mulai, 0, 5) }}–{{ substr($terbaru->waktu_selesai, 0, 5) }} ({{ $terbaru->rule_id }})
                                </span>
                            </div>
                            <p class="text-xs leading-relaxed text-ink">{{ $terbaru->penjelasan }}</p>
                        @else
                            <p class="text-xs text-muted">Belum ada riwayat klasifikasi untuk ruangan ini.</p>
                        @endif
                    </div>

                    <div class="flex justify-end border-t border-line pt-4">
                        <x-button
                            type="button"
                            variant="secondary"
                            size="md"
                            onclick="document.getElementById('detail-room-{{ $room->id }}').close()"
                        >
                            Tutup
                        </x-button>
                    </div>
                </div>
            </dialog>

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
    </div>
@endsection
