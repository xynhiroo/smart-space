{{-- Modal Form Tambah / Ubah Jadwal (Native <dialog>) --}}
<dialog
    id="schedule-form-modal"
    x-ref="formModal"
    aria-labelledby="schedule-form-modal-title"
    @click="if ($event.target === $el) closeForm()"
    @cancel.prevent="closeForm()"
    class="w-[calc(100vw-1.5rem)] max-w-lg max-h-[calc(100dvh-2rem)] overflow-y-auto p-0 rounded-[12px] border border-line bg-surface text-ink shadow-[var(--shadow-modal)] focus:outline-none backdrop:bg-[#112250]/45 backdrop:backdrop-blur-[2px]"
>
    <div class="h-0.5 w-full bg-[#E0C58F]" aria-hidden="true"></div>

    <div class="flex items-start justify-between gap-4 border-b border-line px-6 py-4">
        <div>
            <h2
                id="schedule-form-modal-title"
                class="font-display text-lg font-semibold text-ink"
                x-text="formMode === 'edit' ? 'Ubah jadwal' : 'Tambah jadwal'"
            >
                Tambah jadwal
            </h2>
            <p
                class="mt-0.5 text-xs text-muted"
                x-text="formMode === 'edit' ? 'Perbarui rincian jadwal perkuliahan yang dipilih.' : 'Tambahkan jadwal perkuliahan baru pada ruangan tertentu.'"
            >
                Tambahkan jadwal perkuliahan baru pada ruangan tertentu.
            </p>
        </div>

        <button
            type="button"
            @click="closeForm()"
            aria-label="Tutup formulir jadwal"
            class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-[8px] text-muted hover:bg-paper hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250]"
        >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <form
        method="POST"
        :action="formAction"
        @submit="submitting = true"
        class="p-6 space-y-4"
        novalidate
    >
        @csrf
        <input type="hidden" name="_method" value="PUT" :disabled="formMode !== 'edit'">
        <input type="hidden" name="_modal_mode" :value="formMode">
        <input type="hidden" name="_modal_schedule_id" :value="formData.id || ''">
        <input type="hidden" name="_modal_action" :value="formAction">

        {{-- Ruangan --}}
        <div class="space-y-1.5">
            <label for="modal-schedule-room-id" class="block text-sm font-semibold text-ink">
                Ruangan <span class="text-error" aria-hidden="true">*</span>
            </label>
            <select
                id="modal-schedule-room-id"
                name="room_id"
                required
                x-model="formData.room_id"
                @error('room_id') aria-invalid="true" aria-describedby="modal-schedule-room-id-error" @enderror
                class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 @error('room_id') border-error focus:border-error focus:ring-error/20 @enderror"
            >
                <option value="">Pilih ruangan</option>
                @foreach ($roomsFilter ?? [] as $rOpt)
                    <option value="{{ $rOpt->id }}">{{ $rOpt->nama_ruangan }}</option>
                @endforeach
            </select>
            @error('room_id')
                <p id="modal-schedule-room-id-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- Hari --}}
        <div class="space-y-1.5">
            <label for="modal-schedule-hari" class="block text-sm font-semibold text-ink">
                Hari <span class="text-error" aria-hidden="true">*</span>
            </label>
            <select
                id="modal-schedule-hari"
                name="hari"
                required
                x-model="formData.hari"
                @error('hari') aria-invalid="true" aria-describedby="modal-schedule-hari-error" @enderror
                class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 @error('hari') border-error focus:border-error focus:ring-error/20 @enderror"
            >
                <option value="">Pilih hari</option>
                @foreach ($hariPilihan ?? \App\Models\Schedule::HARI as $hOpt)
                    <option value="{{ $hOpt }}">{{ $hOpt }}</option>
                @endforeach
            </select>
            @error('hari')
                <p id="modal-schedule-hari-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- Jam mulai & selesai --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="modal-schedule-jam-mulai" class="block text-sm font-semibold text-ink">
                    Jam mulai <span class="text-error" aria-hidden="true">*</span>
                </label>
                <input
                    id="modal-schedule-jam-mulai"
                    name="jam_mulai"
                    type="time"
                    step="600"
                    min="07:00"
                    max="23:00"
                    required
                    x-model="formData.jam_mulai"
                    @error('jam_mulai') aria-invalid="true" aria-describedby="modal-schedule-jam-mulai-error" @enderror
                    class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink tabular-nums focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 @error('jam_mulai') border-error focus:border-error focus:ring-error/20 @enderror"
                />
                @error('jam_mulai')
                    <p id="modal-schedule-jam-mulai-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="modal-schedule-jam-selesai" class="block text-sm font-semibold text-ink">
                    Jam selesai <span class="text-error" aria-hidden="true">*</span>
                </label>
                <input
                    id="modal-schedule-jam-selesai"
                    name="jam_selesai"
                    type="time"
                    step="600"
                    min="07:00"
                    max="23:00"
                    required
                    x-model="formData.jam_selesai"
                    @error('jam_selesai') aria-invalid="true" aria-describedby="modal-schedule-jam-selesai-error" @enderror
                    class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink tabular-nums focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 @error('jam_selesai') border-error focus:border-error focus:ring-error/20 @enderror"
                />
                @error('jam_selesai')
                    <p id="modal-schedule-jam-selesai-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <p class="text-xs text-muted leading-relaxed -mt-1">
            Rentang operasional <span class="font-medium text-ink tabular-nums">07.00–23.00</span> WIB, kelipatan <span class="font-medium text-ink tabular-nums">10</span> menit, tidak melewati jeda <span class="font-medium text-ink tabular-nums">17.00–17.10</span> WIB. Jadwal yang bertumpuk pada ruangan dan hari yang sama ditolak.
        </p>

        {{-- Mata kuliah --}}
        <div class="space-y-1.5">
            <label for="modal-schedule-mata-kuliah" class="block text-sm font-semibold text-ink">
                Mata kuliah <span class="text-error" aria-hidden="true">*</span>
            </label>
            <input
                id="modal-schedule-mata-kuliah"
                name="mata_kuliah"
                type="text"
                maxlength="255"
                required
                placeholder="Contoh: Pemrograman Web"
                x-model="formData.mata_kuliah"
                @error('mata_kuliah') aria-invalid="true" aria-describedby="modal-schedule-mata-kuliah-error" @enderror
                class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/70 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 @error('mata_kuliah') border-error focus:border-error focus:ring-error/20 @enderror"
            />
            @error('mata_kuliah')
                <p id="modal-schedule-mata-kuliah-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- Kelas & Shift --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="modal-schedule-kelas" class="block text-sm font-semibold text-ink">
                    Kelas
                </label>
                <input
                    id="modal-schedule-kelas"
                    name="kelas"
                    type="text"
                    maxlength="50"
                    placeholder="Contoh: IF-3A"
                    x-model="formData.kelas"
                    @error('kelas') aria-invalid="true" aria-describedby="modal-schedule-kelas-error" @enderror
                    class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/70 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 @error('kelas') border-error focus:border-error focus:ring-error/20 @enderror"
                />
                @error('kelas')
                    <p id="modal-schedule-kelas-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="modal-schedule-shift" class="block text-sm font-semibold text-ink">
                    Shift
                </label>
                <input
                    id="modal-schedule-shift"
                    name="shift"
                    type="text"
                    maxlength="20"
                    placeholder="Opsional"
                    x-model="formData.shift"
                    @error('shift') aria-invalid="true" aria-describedby="modal-schedule-shift-error" @enderror
                    class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/70 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 @error('shift') border-error focus:border-error focus:ring-error/20 @enderror"
                />
                @error('shift')
                    <p id="modal-schedule-shift-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Dosen --}}
        <div class="space-y-1.5">
            <label for="modal-schedule-dosen" class="block text-sm font-semibold text-ink">
                Dosen
            </label>
            <input
                id="modal-schedule-dosen"
                name="dosen"
                type="text"
                maxlength="100"
                placeholder="Opsional"
                x-model="formData.dosen"
                @error('dosen') aria-invalid="true" aria-describedby="modal-schedule-dosen-error" @enderror
                class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/70 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 @error('dosen') border-error focus:border-error focus:ring-error/20 @enderror"
            />
            @error('dosen')
                <p id="modal-schedule-dosen-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <p class="rounded-[8px] border border-line bg-paper/70 px-3.5 py-2.5 text-xs text-ink/80 leading-relaxed">
            Perubahan manual ditandai <span class="font-semibold text-ink">Dikoreksi</span>. Jalankan ulang klasifikasi di Dashboard setelah menyimpan agar hasil analisis ikut diperbarui.
        </p>

        <div class="flex items-center justify-end gap-3 border-t border-line pt-4">
            <button
                type="button"
                @click="closeForm()"
                class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] border border-line bg-surface px-4 py-2 text-sm font-medium text-ink hover:bg-paper focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] transition-colors"
            >
                Batal
            </button>

            <button
                type="submit"
                :disabled="submitting"
                :aria-busy="submitting ? 'true' : 'false'"
                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-[8px] bg-[#112250] px-5 py-2 text-sm font-medium text-white hover:bg-[#1B326E] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] focus-visible:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed transition-colors"
            >
                <svg
                    x-show="submitting"
                    x-cloak
                    class="h-4 w-4 animate-spin text-white"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span x-text="submitting ? 'Menyimpan...' : 'Simpan'">Simpan</span>
            </button>
        </div>
    </form>
</dialog>
