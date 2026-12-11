<div class="space-y-5">
    <div class="space-y-1.5">
        <label for="room_id" class="block text-sm font-semibold text-ink">Ruangan</label>
        <select id="room_id" name="room_id" required class="w-full rounded-kontrol border border-line bg-surface px-3 py-2.5 text-ink text-sm min-h-[44px] focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-colors">
            <option value="">Pilih ruangan</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" @selected((string) old('room_id', $schedule?->room_id) === (string) $room->id)>{{ $room->nama_ruangan }}</option>
            @endforeach
        </select>
        @error('room_id')
            <p class="text-xs text-error font-medium" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="space-y-1.5">
        <label for="hari" class="block text-sm font-semibold text-ink">Hari</label>
        <select id="hari" name="hari" required class="w-full rounded-kontrol border border-line bg-surface px-3 py-2.5 text-ink text-sm min-h-[44px] focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-colors">
            <option value="">Pilih hari</option>
            @foreach (\App\Models\Schedule::HARI as $hari)
                <option value="{{ $hari }}" @selected(old('hari', $schedule?->hari) === $hari)>{{ $hari }}</option>
            @endforeach
        </select>
        @error('hari')
            <p class="text-xs text-error font-medium" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-input
            label="Jam mulai"
            name="jam_mulai"
            type="time"
            value="{{ old('jam_mulai', $schedule?->jam_mulai ? substr($schedule->jam_mulai, 0, 5) : null) }}"
            required
        />

        <x-input
            label="Jam selesai"
            name="jam_selesai"
            type="time"
            value="{{ old('jam_selesai', $schedule?->jam_selesai ? substr($schedule->jam_selesai, 0, 5) : null) }}"
            required
            helper="Jadwal yang bertumpuk pada ruangan dan hari yang sama ditolak. Jadwal yang bersambung (08.00-10.00 lalu 10.00-12.00) diperbolehkan."
        />
    </div>

    <x-input
        label="Mata kuliah"
        name="mata_kuliah"
        value="{{ old('mata_kuliah', $schedule?->mata_kuliah) }}"
        maxlength="255"
        required
        placeholder="Contoh: Mata Kuliah Uji"
    />

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-input
            label="Kelas"
            name="kelas"
            value="{{ old('kelas', $schedule?->kelas) }}"
            maxlength="50"
            placeholder="Contoh: 3A"
        />

        <x-input
            label="Shift"
            name="shift"
            value="{{ old('shift', $schedule?->shift) }}"
            maxlength="20"
            placeholder="Opsional"
        />
    </div>

    <x-input
        label="Dosen"
        name="dosen"
        value="{{ old('dosen', $schedule?->dosen) }}"
        maxlength="100"
        placeholder="Opsional"
    />

    <div class="flex items-center gap-3 pt-4 border-t border-line">
        <x-button type="submit" variant="primary">
            {{ $submitLabel }}
        </x-button>
        <a href="{{ route('admin.schedules.index') }}" class="inline-flex items-center justify-center rounded-kontrol border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:bg-paper focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors min-h-[44px]">
            Batal
        </a>
    </div>
</div>
