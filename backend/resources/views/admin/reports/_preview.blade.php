@php
    $petaIsi = $laporan['peta_isi'] ?? [
        'ringkasan_utilisasi' => true,
        'status_per_ruang' => true,
        'pemakaian_luar_jadwal' => true,
        'insight' => true,
    ];
    $ambang = $laporan['ambang'] ?? [];
    $ru = $laporan['ringkasan_utilisasi'] ?? [
        'jumlah_ruangan' => count($laporan['utilisasi'] ?? []),
        'menit_terjadwal' => 0,
        'menit_terpakai' => 0,
        'jam_terjadwal' => 0,
        'jam_terpakai' => 0,
        'utilisasi_pct' => null,
        'kategori' => null,
    ];
@endphp

<article class="rounded-[12px] border border-[#D9CBC2] bg-white p-5 shadow-sm sm:p-8 space-y-6">
    {{-- Header Dokumen --}}
    <header class="border-b border-[#D9CBC2] pb-5 space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-1">
                <p class="text-xs font-medium uppercase tracking-wider text-muted">Politeknik Negeri Batam</p>
                <h2 class="font-display text-xl font-semibold tracking-tight text-[#112250] sm:text-2xl">
                    Laporan pemanfaatan ruang
                </h2>
                <p class="text-sm text-muted tabular-nums">
                    {{ $laporan['periode_pendek'] ?? 'Semester' }} &middot; {{ $laporan['rentang_label'] ?? ($laporan['tanggal_mulai'].' - '.$laporan['tanggal_selesai']) }}
                </p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-[#E0C58F] bg-[#E0C58F]/35 px-2.5 py-1 text-xs font-semibold text-[#112250]">
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Data simulasi</span>
            </span>
        </div>

        <p class="text-xs text-muted">
            Cakupan: <strong class="font-semibold text-[#112250]">{{ $laporan['ruang_label'] ?? 'Semua ruang' }}</strong>
        </p>
    </header>

    @if (! ($laporan['ada_data'] ?? false))
        <div class="rounded-[8px] border border-dashed border-[#D9CBC2] bg-[#F5F0E9]/60 px-5 py-8 text-center space-y-2">
            <p class="font-display text-base font-semibold text-[#112250]">Belum ada data klasifikasi pada periode ini</p>
            <p class="mx-auto max-w-md text-xs text-muted leading-relaxed">
                Pilih rentang tanggal lain yang memiliki data simulasi atau jalankan klasifikasi ulang dari Dashboard Admin terlebih dahulu.
            </p>
        </div>
    @else
        {{-- Bagian 1: Ringkasan Utilisasi --}}
        @if ($petaIsi['ringkasan_utilisasi'] ?? false)
            <section class="space-y-3" aria-labelledby="preview-ringkasan-heading">
                <h3 id="preview-ringkasan-heading" class="font-display text-sm font-semibold text-[#112250]">
                    Ringkasan utilisasi
                </h3>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-[8px] border border-[#D9CBC2] bg-[#F5F0E9]/45 p-3">
                        <p class="text-xs text-muted">Ruangan dipilih</p>
                        <p class="mt-1 font-display text-xl font-semibold text-[#112250] tabular-nums">{{ $ru['jumlah_ruangan'] }}</p>
                    </div>
                    <div class="rounded-[8px] border border-[#D9CBC2] bg-[#F5F0E9]/45 p-3">
                        <p class="text-xs text-muted">Jam terjadwal</p>
                        <p class="mt-1 font-display text-xl font-semibold text-[#112250] tabular-nums">{{ number_format((float) $ru['jam_terjadwal'], 1, ',', '.') }}</p>
                    </div>
                    <div class="rounded-[8px] border border-[#D9CBC2] bg-[#F5F0E9]/45 p-3">
                        <p class="text-xs text-muted">Jam terpakai</p>
                        <p class="mt-1 font-display text-xl font-semibold text-[#112250] tabular-nums">{{ number_format((float) $ru['jam_terpakai'], 1, ',', '.') }}</p>
                    </div>
                    <div class="rounded-[8px] border border-[#D9CBC2] bg-[#F5F0E9]/45 p-3 space-y-1">
                        <p class="text-xs text-muted">Utilisasi gabungan</p>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <p class="font-display text-xl font-semibold text-[#112250] tabular-nums">
                                {{ $ru['utilisasi_pct'] !== null ? number_format((float) $ru['utilisasi_pct'], 1, ',', '.').'%' : '-' }}
                            </p>
                            @if ($ru['kategori'] !== null)
                                <x-utilization-badge :kategori="$ru['kategori']" />
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- Bagian 2: Status per ruang --}}
        @if ($petaIsi['status_per_ruang'] ?? false)
            <section class="space-y-3" aria-labelledby="preview-ruang-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 id="preview-ruang-heading" class="font-display text-sm font-semibold text-[#112250]">
                        Status per ruang
                    </h3>
                    <p class="text-xs text-muted tabular-nums">
                        {{ count($laporan['utilisasi']) }} ruangan
                    </p>
                </div>

                <div class="overflow-x-auto rounded-[8px] border border-[#D9CBC2]">
                    <table class="min-w-full divide-y divide-[#D9CBC2] text-xs">
                        <thead class="bg-[#F5F0E9]">
                            <tr class="text-left font-semibold text-[#112250]">
                                <th scope="col" class="px-3.5 py-2.5">Ruangan</th>
                                <th scope="col" class="px-3.5 py-2.5 text-right">Jam terjadwal</th>
                                <th scope="col" class="px-3.5 py-2.5 text-right">Jam terpakai</th>
                                <th scope="col" class="px-3.5 py-2.5 text-right">Utilisasi</th>
                                <th scope="col" class="px-3.5 py-2.5">Kategori</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#D9CBC2]/70 bg-white">
                            @forelse ($laporan['utilisasi'] as $item)
                                <tr>
                                    <td class="px-3.5 py-2.5 font-medium text-[#112250] whitespace-nowrap">{{ $item['nama_ruangan'] }}</td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums text-ink">{{ number_format($item['menit_terjadwal'] / 60, 1, ',', '.') }} jam</td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums text-ink">{{ number_format($item['menit_terpakai'] / 60, 1, ',', '.') }} jam</td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums font-semibold text-[#112250]">
                                        {{ $item['utilisasi_pct'] !== null ? number_format((float) $item['utilisasi_pct'], 1, ',', '.').'%' : '-' }}
                                    </td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                                        @if ($item['kategori'] !== null)
                                            <x-utilization-badge :kategori="$item['kategori']" />
                                        @else
                                            <span class="text-xs text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3.5 py-4 text-center text-muted">Tidak ada data ruangan untuk filter yang dipilih.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (! empty($ambang))
                    <p class="text-[11px] text-muted tabular-nums">
                        Batas kategori aktif: Rendah {{ $ambang['utilization_low_min'] }}-{{ $ambang['utilization_low_max'] }}%
                        &middot; Sedang {{ $ambang['utilization_medium_min'] }}-{{ $ambang['utilization_medium_max'] }}%
                        &middot; Tinggi {{ $ambang['utilization_high_min'] }}-{{ $ambang['utilization_high_max'] }}%.
                    </p>
                @endif
            </section>
        @endif

        {{-- Bagian 3: Pemakaian di luar jadwal --}}
        @if ($petaIsi['pemakaian_luar_jadwal'] ?? false)
            <section class="space-y-3" aria-labelledby="preview-luar-jadwal-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 id="preview-luar-jadwal-heading" class="font-display text-sm font-semibold text-[#112250]">
                        Pemakaian di luar jadwal
                    </h3>
                    <span class="text-xs text-muted tabular-nums">{{ count($laporan['episode_luar_jadwal']) }} episode</span>
                </div>

                @if (count($laporan['episode_luar_jadwal']) === 0)
                    <div class="rounded-[8px] border border-[#D9CBC2] bg-[#F5F0E9]/45 px-4 py-3 text-xs text-muted">
                        Tidak tercatat episode pemakaian di luar jadwal pada periode dan ruangan yang dipilih.
                    </div>
                @else
                    <div class="overflow-x-auto rounded-[8px] border border-[#D9CBC2]">
                        <table class="min-w-full divide-y divide-[#D9CBC2] text-xs">
                            <thead class="bg-[#F5F0E9]">
                                <tr class="text-left font-semibold text-[#112250]">
                                    <th scope="col" class="px-3.5 py-2.5">Tanggal</th>
                                    <th scope="col" class="px-3.5 py-2.5">Ruangan</th>
                                    <th scope="col" class="px-3.5 py-2.5">Jam</th>
                                    <th scope="col" class="px-3.5 py-2.5 text-right">Durasi</th>
                                    <th scope="col" class="px-3.5 py-2.5">Aturan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#D9CBC2]/70 bg-white">
                                @foreach (array_slice($laporan['episode_luar_jadwal'], 0, 8) as $episode)
                                    <tr>
                                        <td class="px-3.5 py-2.5 tabular-nums whitespace-nowrap">{{ $episode['tanggal'] }}</td>
                                        <td class="px-3.5 py-2.5 font-medium text-[#112250] whitespace-nowrap">{{ $episode['ruang'] }}</td>
                                        <td class="px-3.5 py-2.5 tabular-nums whitespace-nowrap">{{ $episode['mulai'] }}-{{ $episode['selesai'] }}</td>
                                        <td class="px-3.5 py-2.5 text-right tabular-nums whitespace-nowrap">{{ $episode['menit_terpakai'] }} menit</td>
                                        <td class="px-3.5 py-2.5 whitespace-nowrap">
                                            <x-status-badge status="dipakai_di_luar_jadwal" size="sm" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if (count($laporan['episode_luar_jadwal']) > 8)
                        <p class="text-[11px] text-muted tabular-nums">
                            Menampilkan 8 dari {{ count($laporan['episode_luar_jadwal']) }} episode. Seluruh episode tersedia di file PDF dan Excel.
                        </p>
                    @endif
                @endif
            </section>
        @endif

        {{-- Bagian 4: Insight --}}
        @if ($petaIsi['insight'] ?? false)
            <section class="space-y-2.5" aria-labelledby="preview-insight-heading">
                <h3 id="preview-insight-heading" class="font-display text-sm font-semibold text-[#112250]">
                    Insight
                </h3>
                <div class="rounded-[8px] border border-[#D9CBC2] border-l-4 border-l-[#3C507D] bg-[#F5F0E9]/50 p-4 space-y-2 text-xs leading-relaxed text-[#112250]">
                    @forelse ($laporan['kesimpulan']['baris'] ?? [] as $kalimat)
                        <p>{{ $kalimat }}</p>
                    @empty
                        <p class="text-muted">Ringkasan analisis otomatis belum tersedia untuk kombinasi filter ini.</p>
                    @endforelse
                </div>
            </section>
        @endif
    @endif

    {{-- Footer Lembar Kertas --}}
    <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-[#D9CBC2] pt-4 text-[11px] text-muted">
        <span>Data simulasi &middot; Bukan statistik aktual institusi</span>
        <span class="tabular-nums">Pratinjau A4</span>
    </footer>
</article>
