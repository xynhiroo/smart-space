{{-- Modal Form Tambah / Ubah Ruangan (Native <dialog>) --}}
<dialog
    id="room-form-modal"
    x-ref="formModal"
    aria-labelledby="room-form-modal-title"
    @click="if ($event.target === $el) closeForm()"
    @cancel.prevent="closeForm()"
    class="w-[calc(100vw-1.5rem)] max-w-lg max-h-[calc(100dvh-2rem)] overflow-y-auto p-0 rounded-[12px] border border-line bg-surface text-ink shadow-[var(--shadow-modal)] focus:outline-none backdrop:bg-[#112250]/45 backdrop:backdrop-blur-[2px]"
>
    <div class="h-0.5 w-full bg-[#E0C58F]" aria-hidden="true"></div>

    <div class="flex items-start justify-between gap-4 border-b border-line px-6 py-4">
        <div>
            <h2
                id="room-form-modal-title"
                class="font-display text-lg font-semibold text-ink"
                x-text="formMode === 'edit' ? 'Ubah ruangan' : 'Tambah ruangan'"
            >
                Tambah ruangan
            </h2>
            <p
                class="mt-0.5 text-xs text-muted"
                x-text="formMode === 'edit' ? 'Perbarui informasi ruangan yang dipilih.' : 'Tambahkan data ruangan baru ke daftar master.'"
            >
                Tambahkan data ruangan baru ke daftar master.
            </p>
        </div>

        <button
            type="button"
            @click="closeForm()"
            aria-label="Tutup formulir ruangan"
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
        <input type="hidden" name="_modal_room_id" :value="formData.id || ''">
        <input type="hidden" name="_modal_action" :value="formAction">

        {{-- 1. Nama ruangan --}}
        <div class="space-y-1.5">
            <label for="modal-nama-ruangan" class="block text-sm font-semibold text-ink">
                Nama ruangan <span class="text-error" aria-hidden="true">*</span>
            </label>
            <input
                id="modal-nama-ruangan"
                name="nama_ruangan"
                type="text"
                maxlength="50"
                required
                placeholder="Masukkan nama ruangan"
                x-model="formData.nama_ruangan"
                @error('nama_ruangan') aria-invalid="true" aria-describedby="modal-nama-ruangan-error" @enderror
                class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/70 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 @error('nama_ruangan') border-error focus:border-error focus:ring-error/20 @enderror"
            />
            @error('nama_ruangan')
                <p id="modal-nama-ruangan-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- 2. Kapasitas --}}
        <div class="space-y-1.5">
            <label for="modal-kapasitas" class="block text-sm font-semibold text-ink">
                Kapasitas <span class="text-error" aria-hidden="true">*</span>
            </label>
            <input
                id="modal-kapasitas"
                name="kapasitas"
                type="number"
                inputmode="numeric"
                min="1"
                max="1000"
                required
                placeholder="Masukkan jumlah orang"
                x-model="formData.kapasitas"
                @error('kapasitas') aria-invalid="true" aria-describedby="modal-kapasitas-error" @enderror
                class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink tabular-nums placeholder:text-muted/70 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 @error('kapasitas') border-error focus:border-error focus:ring-error/20 @enderror"
            />
            @error('kapasitas')
                <p id="modal-kapasitas-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- 3. Lokasi (1 input teks saja) --}}
        <div class="space-y-1.5">
            <label for="modal-lokasi" class="block text-sm font-semibold text-ink">
                Lokasi
            </label>
            <input
                id="modal-lokasi"
                name="lokasi"
                type="text"
                maxlength="100"
                placeholder="Gedung dan lantai"
                x-model="formData.lokasi"
                @error('lokasi') aria-invalid="true" aria-describedby="modal-lokasi-error" @enderror
                class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/70 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 @error('lokasi') border-error focus:border-error focus:ring-error/20 @enderror"
            />
            @error('lokasi')
                <p id="modal-lokasi-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- 4. Kondisi --}}
        <div class="space-y-1.5">
            <label for="modal-status" class="block text-sm font-semibold text-ink">
                Kondisi <span class="text-error" aria-hidden="true">*</span>
            </label>
            <select
                id="modal-status"
                name="status"
                required
                x-model="formData.status"
                aria-describedby="modal-status-helper @error('status') modal-status-error @enderror"
                @error('status') aria-invalid="true" @enderror
                class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
            >
                <option value="tersedia">Tersedia</option>
                <option value="tidak tersedia">Tidak tersedia</option>
            </select>
            <p id="modal-status-helper" class="text-xs text-muted">
                Kondisi administratif, bukan status okupansi.
            </p>
            @error('status')
                <p id="modal-status-error" class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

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
