        <div class="overflow-hidden rounded-panel border border-line bg-surface shadow-xs">
            <div class="overflow-x-auto">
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
                            <tr class="hover:bg-paper/50 transition-colors">
                                <td class="px-5 py-4 font-semibold text-ink">{{ $schedule->room?->nama_ruangan ?? '-' }}</td>
                                <td class="px-5 py-4 text-ink/80">{{ $schedule->hari }}</td>
                                <td class="px-5 py-4 text-ink/80 tabular-nums">{{ substr($schedule->jam_mulai, 0, 5) }} - {{ substr($schedule->jam_selesai, 0, 5) }}</td>
                                <td class="px-5 py-4 text-ink">{{ $schedule->mata_kuliah }}</td>
                                <td class="px-5 py-4 text-ink/80">{{ $schedule->kelas ?? '-' }}</td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button
                                            type="button"
                                            data-row-action="detail" data-row-id="{{ $schedule->id }}"
                                            class="inline-flex items-center text-sm font-medium text-ink hover:text-primary focus:outline-none focus:underline px-2 min-h-[44px] min-w-[44px] justify-center"
                                        >
                                            Detail
                                        </button>
                                        <a href="{{ route('admin.schedules.edit', $schedule) }}" class="inline-flex items-center text-sm font-medium text-primary hover:text-ink focus:outline-none focus:underline px-2 min-h-[44px] min-w-[44px] justify-center">
                                            Ubah
                                        </a>
                                        <button
                                            type="button"
                                            data-row-action="delete" data-row-id="{{ $schedule->id }}"
                                            class="inline-flex items-center text-sm font-medium text-error hover:text-bad-text focus:outline-none focus:underline px-2 min-h-[44px] min-w-[44px] justify-center"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <p class="text-sm font-medium text-ink">Belum ada jadwal.</p>
                                    <p class="text-xs text-ink/60 mt-1">Tambahkan jadwal perkuliahan untuk mulai menghitung utilisasi ruangan.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($schedules->hasPages())
            <div class="mt-4">
                {{ $schedules->links() }}
            </div>
        @endif

        @foreach ($schedules as $schedule)
            @php
                $mulaiDetik = strtotime($schedule->jam_mulai);
                $selesaiDetik = strtotime($schedule->jam_selesai);
                $durasiMenit = ($mulaiDetik !== false && $selesaiDetik !== false && $selesaiDetik > $mulaiDetik)
                    ? (int) round(($selesaiDetik - $mulaiDetik) / 60)
                    : 0;
                $changes = ($riwayatPerubahan ?? collect())->get($schedule->id, collect());
            @endphp
            <dialog
                id="detail-schedule-{{ $schedule->id }}"
                aria-labelledby="detail-schedule-title-{{ $schedule->id }}"
                onclick="if (event.target === this) this.close()"
                class="w-full max-w-2xl p-0 rounded-panel border border-line bg-surface text-ink shadow-[var(--shadow-modal)] focus:outline-none backdrop:bg-ink/50"
            >
                <div class="p-6 space-y-5">
                    <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
                        <div>
                            <h2 id="detail-schedule-title-{{ $schedule->id }}" class="font-display text-lg font-semibold text-ink">
                                Detail Jadwal: {{ $schedule->mata_kuliah }}
                            </h2>
                            <p class="text-xs text-muted mt-0.5">
                                {{ $schedule->room?->nama_ruangan ?? '-' }} &middot; {{ $schedule->hari }}, {{ substr($schedule->jam_mulai, 0, 5) }}–{{ substr($schedule->jam_selesai, 0, 5) }} WIB
                            </p>
                        </div>
                        <button
                            type="button"
                            onclick="document.getElementById('detail-schedule-{{ $schedule->id }}').close()"
                            aria-label="Tutup detail jadwal"
                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] text-muted hover:bg-paper hover:text-ink"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Ruangan &amp; Lokasi</dt>
                            <dd class="mt-0.5 font-semibold text-ink">
                                {{ $schedule->room?->nama_ruangan ?? '-' }}
                                <span class="block text-xs font-normal text-muted">
                                    {{ $schedule->room?->lokasi ?? 'Lokasi belum diisi' }} &middot; {{ $schedule->room?->kapasitas ? $schedule->room->kapasitas . ' Kursi' : '-' }}
                                </span>
                            </dd>
                        </div>
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Hari, Jam &amp; Durasi</dt>
                            <dd class="mt-0.5 font-semibold text-ink tabular-nums">
                                {{ $schedule->hari }}, {{ substr($schedule->jam_mulai, 0, 5) }}–{{ substr($schedule->jam_selesai, 0, 5) }} WIB
                                <span class="block text-xs font-normal text-muted">{{ $durasiMenit }} menit</span>
                            </dd>
                        </div>
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Mata Kuliah</dt>
                            <dd class="mt-0.5 font-semibold text-ink">{{ $schedule->mata_kuliah }}</dd>
                        </div>
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Kelas &amp; Shift</dt>
                            <dd class="mt-0.5 font-medium text-ink">
                                {{ $schedule->kelas ?? '-' }} &middot; {{ $schedule->shift ?? '-' }}
                            </dd>
                        </div>
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Dosen Pengampu</dt>
                            <dd class="mt-0.5 font-medium text-ink">{{ $schedule->dosen ?? '-' }}</dd>
                        </div>
                        <div class="rounded-[8px] border border-line bg-paper/60 p-3">
                            <dt class="text-xs text-muted">Sumber Data</dt>
                            <dd class="mt-0.5 font-semibold text-ink">
                                {{ $schedule->isOverride() ? 'Override Admin' : 'Seed' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="rounded-[8px] border border-line bg-paper p-4 space-y-2">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-muted">Riwayat Perubahan</h3>
                        @if ($changes->isNotEmpty())
                            <ul class="divide-y divide-line text-xs">
                                @foreach ($changes->take(5) as $chg)
                                    <li class="py-2 flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-medium text-ink capitalize">{{ $chg->aksi }} oleh {{ $chg->admin_nama ?? 'Admin' }}</span>
                                        <span class="text-muted tabular-nums">{{ $chg->created_at }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-xs text-muted">Belum ada catatan perubahan manual untuk jadwal ini.</p>
                        @endif
                    </div>

                    <div class="flex justify-end border-t border-line pt-4">
                        <x-button
                            type="button"
                            variant="secondary"
                            size="md"
                            onclick="document.getElementById('detail-schedule-{{ $schedule->id }}').close()"
                        >
                            Tutup
                        </x-button>
                    </div>
                </div>
            </dialog>

            <x-confirm-dialog
                :id="'delete-schedule-' . $schedule->id"
                title="Hapus Jadwal"
                :message="'Apakah Anda yakin ingin menghapus jadwal ' . $schedule->mata_kuliah . ' (' . $schedule->hari . ' ' . substr($schedule->jam_mulai, 0, 5) . '-' . substr($schedule->jam_selesai, 0, 5) . ')? Tindakan ini tidak dapat dibatalkan.'"
                type="danger"
                confirmLabel="Hapus Jadwal"
                cancelLabel="Batal"
                :action="route('admin.schedules.destroy', $schedule)"
                method="DELETE"
            />
        @endforeach
