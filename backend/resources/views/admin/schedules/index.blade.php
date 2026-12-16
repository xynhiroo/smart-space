@extends('layouts.admin', ['title' => 'Kelola Jadwal'])

@section('content')
    <div class="space-y-6" x-data="{ loadingFilter: false }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold font-display text-ink tracking-tight">Kelola Jadwal</h1>
                <p class="text-sm text-ink/70 mt-1">Kelola jadwal perkuliahan per ruangan dan hari.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    onclick="document.getElementById('import-schedule-dialog').showModal()"
                    class="inline-flex items-center justify-center gap-2 rounded-kontrol border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:bg-paper focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors min-h-[44px]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>Impor XLSX</span>
                </button>
                <a href="{{ route('admin.schedules.create') }}" class="inline-flex items-center justify-center gap-2 rounded-kontrol bg-primary px-4 py-2.5 text-sm font-medium text-surface hover:bg-ink focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors min-h-[44px]">
                    Tambah jadwal
                </a>
            </div>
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

        {{-- Pencarian & Filter Jadwal --}}
        <form
            method="GET"
            action="{{ route('admin.schedules.index') }}"
            @submit="loadingFilter = true"
            class="rounded-panel border border-line bg-surface p-4 shadow-xs"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 sm:items-end">
                <x-input
                    label="Cari mata kuliah, kelas, dosen, atau ruang"
                    name="cari"
                    type="search"
                    :value="$cari ?? ''"
                    placeholder="Contoh: Basis Data atau GU 702"
                    autocomplete="off"
                />

                <div class="space-y-1.5">
                    <label for="filter-room-jadwal" class="block text-sm font-medium text-ink">Ruangan</label>
                    <select
                        id="filter-room-jadwal"
                        name="room_id"
                        class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:border-primary focus:ring-primary/20"
                    >
                        <option value="">Semua Ruangan</option>
                        @foreach ($roomsFilter ?? [] as $rFilter)
                            <option value="{{ $rFilter->id }}" @selected(($roomIdFilter ?? null) === $rFilter->id)>{{ $rFilter->nama_ruangan }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label for="filter-hari-jadwal" class="block text-sm font-medium text-ink">Hari</label>
                    <select
                        id="filter-hari-jadwal"
                        name="hari"
                        class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:border-primary focus:ring-primary/20"
                    >
                        <option value="">Semua Hari</option>
                        @foreach ($hariPilihan ?? \App\Models\Schedule::HARI as $hPilihan)
                            <option value="{{ $hPilihan }}" @selected(($hariFilter ?? '') === $hPilihan)>{{ $hPilihan }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-button type="submit" variant="primary" size="md" ::loading="loadingFilter">
                        Terapkan
                    </x-button>
                    @if (($cari ?? '') !== '' || ($roomIdFilter ?? null) !== null || ($hariFilter ?? '') !== '')
                        <a
                            href="{{ route('admin.schedules.index') }}"
                            class="inline-flex min-h-[44px] items-center rounded-kontrol px-3 text-sm font-medium text-primary hover:text-ink hover:underline"
                        >
                            Atur ulang
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div x-show="loadingFilter" style="display: none;" aria-hidden="true">
            <x-skeleton type="schedules-table" count="6" />
        </div>

        <div x-show="!loadingFilter" class="overflow-hidden rounded-panel border border-line bg-surface shadow-xs">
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
                                            onclick="document.getElementById('detail-schedule-{{ $schedule->id }}').showModal()"
                                            class="inline-flex items-center text-sm font-medium text-ink hover:text-primary focus:outline-none focus:underline px-2 min-h-[44px] min-w-[44px] justify-center"
                                        >
                                            Detail
                                        </button>
                                        <a href="{{ route('admin.schedules.edit', $schedule) }}" class="inline-flex items-center text-sm font-medium text-primary hover:text-ink focus:outline-none focus:underline px-2 min-h-[44px] min-w-[44px] justify-center">
                                            Ubah
                                        </a>
                                        <button
                                            type="button"
                                            onclick="document.getElementById('delete-schedule-{{ $schedule->id }}').showModal()"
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

        @php
            $pratinjauImpor = session('impor_jadwal_pratinjau');
            $bukaDialogImpor = session('impor_open') || is_array($pratinjauImpor) || $errors->has('berkas_xlsx');
        @endphp

        <dialog
            id="import-schedule-dialog"
            aria-labelledby="import-schedule-title"
            class="w-full max-w-4xl p-0 rounded-panel border border-line bg-surface text-ink shadow-[var(--shadow-modal)] focus:outline-none backdrop:bg-ink/50"
            @if ($bukaDialogImpor) data-auto-open="true" @endif
        >
            <div class="p-6 space-y-6">
                <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
                    <div>
                        <h2 id="import-schedule-title" class="font-display text-lg font-semibold text-ink">
                            Impor Jadwal dari Berkas XLSX
                        </h2>
                        <p class="text-sm text-ink/70 mt-1">
                            Unggah berkas .xlsx (maks. 2 MB), periksa hasil validasi per baris, lalu simpan jadwal yang valid.
                        </p>
                    </div>
                    <button
                        type="button"
                        onclick="document.getElementById('import-schedule-dialog').close()"
                        class="rounded-kontrol p-2 text-primary hover:bg-paper focus:outline-none focus:ring-2 focus:ring-primary min-h-[44px] min-w-[44px] flex items-center justify-center"
                        aria-label="Tutup dialog impor"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                @if ($errors->has('berkas_xlsx'))
                    <x-alert>
                        {{ $errors->first('berkas_xlsx') }}
                    </x-alert>
                @endif

                {{-- Langkah 1: Unggah Berkas XLSX (Zona Drag & Drop Interaktif) --}}
                <form
                    method="POST"
                    action="{{ route('admin.schedules.import.preview') }}"
                    enctype="multipart/form-data"
                    class="space-y-4"
                    x-data="{
                        fileName: '',
                        fileSizeLabel: '',
                        isDragging: false,
                        setFile(file) {
                            if (!file) {
                                this.fileName = '';
                                this.fileSizeLabel = '';
                                return;
                            }
                            this.fileName = file.name;
                            const kb = file.size / 1024;
                            this.fileSizeLabel = kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : Math.max(1, Math.round(kb)) + ' KB';
                        },
                        handleDrop(event) {
                            this.isDragging = false;
                            const files = event.dataTransfer?.files;
                            if (!files || files.length === 0) return;
                            const input = this.$refs.fileInput;
                            const dt = new DataTransfer();
                            dt.items.add(files[0]);
                            input.files = dt.files;
                            this.setFile(files[0]);
                        },
                        clearFile() {
                            this.$refs.fileInput.value = '';
                            this.setFile(null);
                        }
                    }"
                >
                    @csrf
                    <div
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="handleDrop($event)"
                        :class="isDragging ? 'border-[#112250] bg-[#E0C58F]/20 ring-2 ring-[#E0C58F]' : 'border-line bg-paper/60'"
                        class="rounded-kontrol border-2 border-dashed p-5 space-y-3 transition-colors duration-150"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <label for="berkas_xlsx" class="block text-sm font-semibold text-ink">
                                    Pilih atau seret berkas jadwal (.xlsx) ke sini
                                </label>
                                <p class="text-xs text-muted mt-0.5 leading-relaxed">
                                    Gunakan penulisan hari <code class="font-mono text-ink">Jum'at</code> memakai tanda petik, jam kelipatan <span class="tabular-nums font-medium text-ink">10</span> menit dalam rentang <span class="tabular-nums font-medium text-ink">07.00–23.00</span> WIB, serta tidak melewati jeda <span class="tabular-nums font-medium text-ink">17.00–17.10</span> WIB (maksimal 2 MB).
                                </p>
                            </div>
                            <a
                                href="{{ route('admin.schedules.import.template') }}"
                                class="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:text-ink underline underline-offset-4 min-h-[44px]"
                            >
                                Unduh contoh template .xlsx
                            </a>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                            <input
                                x-ref="fileInput"
                                id="berkas_xlsx"
                                name="berkas_xlsx"
                                type="file"
                                accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                required
                                @change="setFile($event.target.files[0])"
                                class="block w-full text-sm text-ink file:mr-4 file:rounded-kontrol file:border file:border-line file:bg-surface file:px-4 file:py-2 file:text-sm file:font-medium file:text-ink hover:file:bg-paper file:min-h-[44px]"
                            >
                            <x-button type="submit" variant="primary" size="md" class="shrink-0">
                                Pratinjau Berkas
                            </x-button>
                        </div>

                        <div
                            x-show="fileName"
                            style="display: none;"
                            class="flex flex-wrap items-center justify-between gap-2 rounded-[6px] border border-line bg-surface px-3 py-2 text-xs"
                        >
                            <span class="font-medium text-ink tabular-nums">
                                <span x-text="fileName"></span>
                                <span class="text-muted" x-text="' (' + fileSizeLabel + ')'"></span>
                            </span>
                            <button
                                type="button"
                                @click="clearFile()"
                                class="inline-flex min-h-[44px] items-center rounded-[4px] px-2 text-xs font-medium text-error hover:bg-bad-bg focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                            >
                                Hapus berkas
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Langkah 2 & 3: Pratinjau dan Konfirmasi Simpan --}}
                @if (is_array($pratinjauImpor))
                    <div
                        class="space-y-4 border-t border-line pt-4"
                        x-data="{
                            timpaOverride: false,
                            jumlahValid: {{ (int) ($pratinjauImpor['jumlah_valid'] ?? 0) }},
                            jumlahKonflik: {{ (int) ($pratinjauImpor['jumlah_konflik_override'] ?? 0) }}
                        }"
                    >
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="rounded-kontrol border border-line bg-paper px-3.5 py-2.5">
                                <span class="block text-xs text-ink/70">Total Baris</span>
                                <span class="text-lg font-bold text-ink tabular-nums">{{ $pratinjauImpor['total_baris'] }}</span>
                            </div>
                            <div class="rounded-kontrol border border-ok-text/30 bg-ok-bg px-3.5 py-2.5">
                                <span class="block text-xs text-ok-text">Siap Simpan</span>
                                <span class="text-lg font-bold text-ok-text tabular-nums">{{ $pratinjauImpor['jumlah_valid'] }}</span>
                            </div>
                            <div class="rounded-kontrol border border-warn-text/30 bg-warn-bg px-3.5 py-2.5">
                                <span class="block text-xs text-warn-text">Bentrok dengan Jadwal Manual</span>
                                <span class="text-lg font-bold text-warn-text tabular-nums">{{ $pratinjauImpor['jumlah_konflik_override'] }}</span>
                            </div>
                            <div class="rounded-kontrol border border-bad-text/30 bg-bad-bg px-3.5 py-2.5">
                                <span class="block text-xs text-bad-text">Tidak Valid</span>
                                <span class="text-lg font-bold text-bad-text tabular-nums">{{ $pratinjauImpor['jumlah_tidak_valid'] }}</span>
                            </div>
                        </div>

                        <div
                            tabindex="0"
                            role="region"
                            aria-label="Tabel pratinjau hasil validasi berkas XLSX"
                            class="max-h-72 overflow-auto rounded-kontrol border border-line"
                        >
                            <table class="min-w-full text-left text-xs divide-y divide-line">
                                <thead class="bg-paper text-ink sticky top-0">
                                    <tr>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Baris</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Ruangan</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Hari</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Jam</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Mata Kuliah</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Status</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line bg-surface">
                                    @foreach ($pratinjauImpor['baris'] as $baris)
                                        @php
                                            $status = $baris['status'];
                                            $badgeClass = match ($status) {
                                                'tambah', 'perbarui' => 'bg-ok-bg text-ok-text border-ok-text/30',
                                                'konflik_override' => 'bg-warn-bg text-warn-text border-warn-text/30',
                                                default => 'bg-bad-bg text-bad-text border-bad-text/30',
                                            };
                                            $badgeLabel = match ($status) {
                                                'tambah' => 'Tambah',
                                                'perbarui' => 'Perbarui',
                                                'konflik_override' => 'Bentrok dengan Jadwal Manual',
                                                default => 'Tidak Valid',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="px-3 py-2.5 font-medium tabular-nums text-ink">{{ $baris['baris'] }}</td>
                                            <td class="px-3 py-2.5 text-ink">{{ $baris['ruangan'] ?: '-' }}</td>
                                            <td class="px-3 py-2.5 text-ink">{{ $baris['hari'] ?: '-' }}</td>
                                            <td class="px-3 py-2.5 tabular-nums text-ink">{{ $baris['jam_mulai'] ?: '-' }} - {{ $baris['jam_selesai'] ?: '-' }}</td>
                                            <td class="px-3 py-2.5 text-ink">{{ $baris['mata_kuliah'] ?: '-' }}</td>
                                            <td class="px-3 py-2.5">
                                                <span class="inline-flex items-center rounded-[4px] border px-2 py-0.5 text-[11px] font-medium {{ $badgeClass }}">
                                                    {{ $badgeLabel }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2.5 text-ink font-medium">{{ $baris['pesan'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <form method="POST" action="{{ route('admin.schedules.import.store') }}" class="space-y-4">
                            @csrf
                            @if ($pratinjauImpor['jumlah_konflik_override'] > 0)
                                <label class="flex items-center gap-3 rounded-kontrol border border-warn-text/30 bg-warn-bg/60 px-4 py-3 text-sm text-ink cursor-pointer min-h-[44px]">
                                    <input
                                        type="checkbox"
                                        name="timpa_override"
                                        value="1"
                                        x-model="timpaOverride"
                                        class="h-4 w-4 rounded border-line text-primary focus:ring-primary"
                                    >
                                    <span>Timpa jadwal yang sudah diubah manual oleh Admin</span>
                                </label>
                            @endif

                            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                                <button
                                    type="submit"
                                    form="cancel-import-form"
                                    class="inline-flex items-center justify-center rounded-kontrol border border-line bg-surface px-4 py-2 text-sm font-medium text-ink hover:bg-paper min-h-[44px]"
                                >
                                    Batalkan Pratinjau
                                </button>

                                <button
                                    type="submit"
                                    :disabled="jumlahValid === 0 && !(jumlahKonflik > 0 && timpaOverride)"
                                    class="inline-flex items-center justify-center rounded-kontrol bg-primary px-4 py-2 text-sm font-medium text-surface hover:bg-ink disabled:opacity-50 disabled:cursor-not-allowed min-h-[44px]"
                                >
                                    Simpan Jadwal Valid
                                </button>
                            </div>
                        </form>

                        <form id="cancel-import-form" method="POST" action="{{ route('admin.schedules.import.cancel') }}" class="hidden">
                            @csrf
                        </form>
                    </div>
                @endif
            </div>
        </dialog>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const dialog = document.getElementById('import-schedule-dialog');
                if (dialog && dialog.dataset.autoOpen === 'true' && typeof dialog.showModal === 'function') {
                    dialog.showModal();
                }
            });
        </script>
    </div>
@endsection
