<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $laporan['judul'] }}</title>
    <style>
        @page { margin: 100px 40px 70px 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1a1f36; line-height: 1.4; }
        .kop { position: fixed; top: -80px; left: 0; right: 0; height: 60px; border-bottom: 2px solid #112250; }
        .kop h1 { font-size: 15px; margin: 0 0 3px 0; color: #112250; }
        .kop p { margin: 0; font-size: 9px; color: #3c507d; }
        .label { background: #e0c58f; color: #112250; font-weight: bold; padding: 1px 6px; font-size: 8px; }
        .kaki { position: fixed; bottom: -45px; left: 0; right: 0; font-size: 8px; color: #555555; border-top: 1px solid #d9dce5; padding-top: 4px; }
        h2 { font-size: 11px; color: #112250; margin: 14px 0 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        th { background: #112250; color: #ffffff; text-align: left; padding: 4px 5px; font-size: 8.5px; }
        td { border-bottom: 1px solid #d9dce5; padding: 3px 5px; vertical-align: top; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .angka { text-align: right; }
        .tipis td { border-bottom: 0; padding: 1px 5px; }
        .catatan { background: #f6efe0; border: 1px solid #e0c58f; padding: 5px 7px; margin-top: 6px; }
        .kosong { color: #666666; font-style: italic; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>{{ $laporan['judul'] }}</h1>
        <p><span class="label">{{ $laporan['label_sumber'] }}</span> &nbsp; {{ $laporan['periode_label'] }} &middot; {{ $laporan['ruang_label'] }}</p>
    </div>
    <div class="kaki">Smart Space Analytics Platform &middot; Teknik Informatika Politeknik Negeri Batam &middot; Dicetak {{ $laporan['tanggal_cetak'] }}</div>

    <h2>Informasi Laporan</h2>
    <table class="tipis">
        <tr><td style="width: 28%;">Sumber data</td><td>{{ $laporan['label_sumber'] }}</td></tr>
        <tr><td>Periode</td><td>{{ $laporan['periode_label'] }}</td></tr>
        <tr><td>Rentang tanggal</td><td>{{ $laporan['tanggal_mulai'] }} s.d. {{ $laporan['tanggal_selesai'] }}</td></tr>
        <tr><td>Ruang</td><td>{{ $laporan['ruang_label'] }}</td></tr>
        <tr><td>Klasifikasi terakhir dihitung</td><td>{{ $laporan['terakhir_komputasi'] ?? '-' }}</td></tr>
    </table>

    <h2>Kesimpulan Analisis</h2>
    @forelse ($laporan['kesimpulan']['baris'] as $kalimat)
        <p style="margin: 0 0 4px 0;">{{ $kalimat }}</p>
    @empty
        <p class="kosong">Belum ada data pada periode ini.</p>
    @endforelse
    <div class="catatan"><strong>Catatan:</strong> {{ $laporan['kesimpulan']['catatan'] }}</div>

    <h2>Ringkasan Status</h2>
    <table>
        <thead><tr><th>Status</th><th class="angka" style="width: 18%;">Jumlah</th></tr></thead>
        <tbody>
            <tr><td>Total sesi dan episode</td><td class="angka">{{ $laporan['ringkasan']['total_sesi'] }}</td></tr>
            <tr><td>Sesuai jadwal ({{ number_format($laporan['persen_sesuai'], 1, ',', '.') }}%)</td><td class="angka">{{ $laporan['ringkasan']['sesuai_jadwal'] }}</td></tr>
            <tr><td>Kosong meski terjadwal</td><td class="angka">{{ $laporan['ringkasan']['kosong_meski_terjadwal'] }}</td></tr>
            <tr><td>Dipakai di luar jadwal</td><td class="angka">{{ $laporan['ringkasan']['dipakai_di_luar_jadwal'] }}</td></tr>
        </tbody>
    </table>
    <p>
        Sesi dianggap kosong bila terisi kurang dari {{ $laporan['ambang']['empty_min_occupied_minutes'] }} menit.
        Pemakaian di luar jadwal dicatat bila minimal {{ $laporan['ambang']['outside_schedule_min_minutes'] }} menit.
        Kategori utilisasi: rendah {{ $laporan['ambang']['utilization_low_min'] }}-{{ $laporan['ambang']['utilization_low_max'] }}%,
        sedang {{ $laporan['ambang']['utilization_medium_min'] }}-{{ $laporan['ambang']['utilization_medium_max'] }}%,
        tinggi {{ $laporan['ambang']['utilization_high_min'] }}-{{ $laporan['ambang']['utilization_high_max'] }}%.
    </p>

    <h2>Utilisasi per Ruang</h2>
    <table>
        <thead>
            <tr>
                <th>Ruangan</th>
                <th class="angka">Terjadwal (menit)</th>
                <th class="angka">Terpakai (menit)</th>
                <th class="angka">Utilisasi (%)</th>
                <th>Kategori</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($laporan['utilisasi'] as $ruang)
                <tr>
                    <td>{{ $ruang['nama_ruangan'] }}</td>
                    <td class="angka">{{ $ruang['menit_terjadwal'] }}</td>
                    <td class="angka">{{ $ruang['menit_terpakai'] }}</td>
                    <td class="angka">{{ $ruang['utilisasi_pct'] !== null ? number_format((float) $ruang['utilisasi_pct'], 2, ',', '.') : '-' }}</td>
                    <td>{{ $ruang['kategori'] !== null ? ucfirst($ruang['kategori']) : 'Tidak ada jadwal' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Sesi Kosong Meski Terjadwal ({{ count($laporan['sesi_kosong']) }})</h2>
    @if (count($laporan['sesi_kosong']) === 0)
        <p class="kosong">Tidak ada sesi kosong meski terjadwal pada periode ini.</p>
    @else
        <table>
            <thead>
                <tr><th style="width: 13%;">Tanggal</th><th style="width: 14%;">Ruangan</th><th style="width: 13%;">Jam</th><th class="angka" style="width: 12%;">Terpakai/ Terjadwal</th><th>Penjelasan</th></tr>
            </thead>
            <tbody>
                @foreach ($laporan['sesi_kosong'] as $sesi)
                    <tr>
                        <td>{{ $sesi['tanggal'] }}</td>
                        <td>{{ $sesi['ruang'] }}</td>
                        <td>{{ $sesi['mulai'] }}-{{ $sesi['selesai'] }}</td>
                        <td class="angka">{{ $sesi['menit_terpakai'] }}/{{ $sesi['menit_terjadwal'] }}</td>
                        <td>{{ $sesi['rule_id'] }}: {{ $sesi['penjelasan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Pemakaian di Luar Jadwal ({{ count($laporan['episode_luar_jadwal']) }})</h2>
    @if (count($laporan['episode_luar_jadwal']) === 0)
        <p class="kosong">Tidak tercatat pemakaian di luar jadwal pada periode ini.</p>
    @else
        <table>
            <thead>
                <tr><th style="width: 13%;">Tanggal</th><th style="width: 14%;">Ruangan</th><th style="width: 13%;">Jam</th><th class="angka" style="width: 12%;">Durasi (menit)</th><th>Penjelasan</th></tr>
            </thead>
            <tbody>
                @foreach ($laporan['episode_luar_jadwal'] as $episode)
                    <tr>
                        <td>{{ $episode['tanggal'] }}</td>
                        <td>{{ $episode['ruang'] }}</td>
                        <td>{{ $episode['mulai'] }}-{{ $episode['selesai'] }}</td>
                        <td class="angka">{{ $episode['menit_terpakai'] }}</td>
                        <td>{{ $episode['rule_id'] }}: {{ $episode['penjelasan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
