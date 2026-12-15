@php
    $adaFilter = filled($filter['cari']) || filled($filter['lokasi']) || filled($filter['status']);
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-ink/70">
        <p>
            Data per <strong class="tabular-nums text-ink">{{ $slot_terkini->format('H:i') }} WIB</strong>
            (slot 10 menit terkini), {{ $ringkasan['total'] }} ruang
        </p>
        <ul class="flex flex-wrap items-center gap-3" aria-label="Ringkasan status">
            <li class="inline-flex items-center gap-1.5">
                <x-status-badge status="kosong" role="mahasiswa" size="sm" />
                <span class="tabular-nums">{{ $ringkasan['kosong'] }}</span>
            </li>
            <li class="inline-flex items-center gap-1.5">
                <x-status-badge status="terisi" role="mahasiswa" size="sm" />
                <span class="tabular-nums">{{ $ringkasan['terisi'] }}</span>
            </li>
            <li class="inline-flex items-center gap-1.5">
                <x-status-badge status="tidak_ada_data" role="mahasiswa" size="sm" />
                <span class="tabular-nums">{{ $ringkasan['tidak_ada_data'] }}</span>
            </li>
        </ul>
    </div>

    @if ($alasan)
        <div class="rounded-kontrol border border-line bg-paper px-4 py-3 text-sm text-ink/80" role="status">
            Tidak ada data pada slot ini. {{ $alasan }}
        </div>
    @endif

    @if ($ruang->isEmpty())
        @if (filled($filter['cari']))
            <x-empty-state
                title="Ruang tidak ditemukan"
                description="Tidak ada ruang yang cocok dengan kata pencarian. Periksa ejaan atau coba kata lain."
            />
        @elseif ($adaFilter)
            <x-empty-state
                title="Tidak ada ruang dengan filter ini"
                description="Ubah atau atur ulang filter untuk melihat ruang lain."
            />
        @else
            <x-empty-state
                title="Belum ada ruangan"
                description="Data ruangan belum tersedia."
            />
        @endif
    @else
        <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($ruang as $item)
                @php
                    $jadwal = $item['jadwal'];
                    $teksJadwal = $jadwal
                        ? ($jadwal['berlangsung'] ? 'Sedang berlangsung, ' : 'Berikutnya, ')
                            .$jadwal['mulai'].'-'.$jadwal['selesai'].', '.$jadwal['mata_kuliah']
                        : 'Tidak ada jadwal lagi hari ini';
                @endphp
                <li class="flex flex-col gap-2">
                    <x-room-card
                        class="h-full"
                        role="mahasiswa"
                        :name="$item['nama']"
                        :status="$item['status']"
                        :capacity="$item['kapasitas']"
                        :location="$item['lokasi']"
                        :schedule="$teksJadwal"
                    />
                    @if ($item['keterangan'])
                        <p class="px-1 text-xs text-ink/70">{{ $item['keterangan'] }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
