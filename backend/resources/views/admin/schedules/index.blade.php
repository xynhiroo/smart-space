@extends('layouts.admin', ['title' => 'Kelola Jadwal'])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold font-display text-ink tracking-tight">Kelola Jadwal</h1>
                <p class="text-sm text-ink/70 mt-1">Kelola jadwal perkuliahan per ruangan dan hari.</p>
            </div>
            <a href="{{ route('admin.schedules.create') }}" class="inline-flex items-center justify-center gap-2 rounded-kontrol bg-primary px-4 py-2.5 text-sm font-medium text-white hover:bg-ink focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors min-h-[44px]">
                Tambah jadwal
            </a>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-kontrol border border-ok-text/30 bg-ok-bg px-4 py-3 text-sm text-ok-text flex items-center gap-3">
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
                    <tbody class="divide-y divide-line bg-white">
                        @forelse ($schedules as $schedule)
                            <tr class="hover:bg-paper/50 transition-colors">
                                <td class="px-5 py-4 font-semibold text-ink">{{ $schedule->room?->nama_ruangan ?? '-' }}</td>
                                <td class="px-5 py-4 text-ink/80">{{ $schedule->hari }}</td>
                                <td class="px-5 py-4 text-ink/80 tabular-nums">{{ substr($schedule->jam_mulai, 0, 5) }} - {{ substr($schedule->jam_selesai, 0, 5) }}</td>
                                <td class="px-5 py-4 text-ink">{{ $schedule->mata_kuliah }}</td>
                                <td class="px-5 py-4 text-ink/80">{{ $schedule->kelas ?? '-' }}</td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-3">
                                        <a href="{{ route('admin.schedules.edit', $schedule) }}" class="inline-flex items-center text-sm font-medium text-primary hover:text-ink focus:outline-none focus:underline p-1 min-h-[44px] min-w-[44px] justify-center">
                                            Ubah
                                        </a>
                                        <button
                                            type="button"
                                            onclick="document.getElementById('delete-schedule-{{ $schedule->id }}').showModal()"
                                            class="inline-flex items-center text-sm font-medium text-error hover:text-bad-text focus:outline-none focus:underline p-1 min-h-[44px] min-w-[44px] justify-center"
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
    </div>
@endsection
