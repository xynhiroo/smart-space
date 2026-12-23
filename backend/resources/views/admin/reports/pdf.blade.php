<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $laporan['judul'] }}</title>
    <style>
        @page { margin: 84px 34px 62px 34px; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5px;
            color: #112250;
            line-height: 1.4;
        }
        .kop {
            position: fixed;
            top: -66px;
            left: 0;
            right: 0;
            height: 52px;
            border-bottom: 2px solid #112250;
        }
        .kop h1 {
            font-size: 13.5px;
            margin: 0 0 3px 0;
            color: #112250;
        }
        .kop p {
            margin: 0;
            font-size: 8px;
            color: #3c507d;
        }
        .label-sumber {
            background: #e0c58f;
            color: #112250;
            font-weight: bold;
            padding: 1px 6px;
            font-size: 7.5px;
        }
        .kaki {
            position: fixed;
            bottom: -44px;
            left: 0;
            right: 0;
            height: 28px;
            border-top: 1px solid #d9cbc2;
            padding-top: 10px;
            font-size: 7.5px;
            color: #4e5b73;
        }
        .page-break {
            page-break-before: always;
        }
        h2 {
            font-size: 10.5px;
            color: #112250;
            margin: 13px 0 5px 0;
            padding-bottom: 2px;
            border-bottom: 1px solid #e0c58f;
            page-break-after: avoid;
        }
        h3 {
            font-size: 9.2px;
            color: #112250;
            margin: 10px 0 4px 0;
            page-break-after: avoid;
        }
        p {
            margin: 0 0 4px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        th {
            background: #112250;
            color: #ffffff;
            text-align: left;
            padding: 4px 5px;
            font-size: 7.8px;
            border: 0.5px solid #112250;
        }
        td {
            border-bottom: 0.5px solid #d9cbc2;
            padding: 3.5px 5px;
            vertical-align: top;
            font-size: 7.8px;
        }
        tbody tr:nth-child(even) td {
            background: #faf8f5;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
        }
        .angka {
            text-align: right;
        }
        .tengah {
            text-align: center;
        }
        .tipis td {
            border-bottom: 0;
            padding: 1.5px 4px 1.5px 0;
            background: transparent !important;
        }
        .kpi-row {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin: 6px 0 8px 0;
        }
        .kpi-cell {
            width: 25%;
            padding: 7px 8px;
            border: 1px solid #d9cbc2;
            background: #faf8f5 !important;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 7px;
            color: #4e5b73;
            margin-bottom: 2px;
        }
        .kpi-val {
            font-size: 11px;
            font-weight: bold;
            color: #112250;
        }
        .kpi-sub {
            font-size: 7px;
            color: #4e5b73;
            margin-top: 1px;
        }
        .badge {
            display: inline-block;
            padding: 1.5px 5px;
            font-size: 7px;
            font-weight: bold;
            border-radius: 2px;
        }
        .badge-ok {
            background: #e3f1ea;
            color: #1e5c42;
            border: 0.5px solid #b5dac6;
        }
        .badge-warn {
            background: #fbefd5;
            color: #7a4f0c;
            border: 0.5px solid #ebd094;
        }
        .badge-bad {
            background: #f9e1df;
            color: #8c1d18;
            border: 0.5px solid #e6b8b4;
        }
        .badge-netral {
            background: #f5f0e9;
            color: #4e5b73;
            border: 0.5px solid #d9cbc2;
        }
        .total-row td {
            background: #f5f0e9 !important;
            font-weight: bold;
            border-top: 1.2px solid #112250;
            border-bottom: 1.5px solid #112250;
        }
        .catatan {
            background: #f5f0e9;
            border-left: 3px solid #e0c58f;
            border-top: 0.5px solid #d9cbc2;
            border-right: 0.5px solid #d9cbc2;
            border-bottom: 0.5px solid #d9cbc2;
            padding: 5px 8px;
            margin-top: 5px;
            font-size: 7.6px;
            color: #112250;
        }
        .note-kecil {
            font-size: 7.4px;
            color: #4e5b73;
            margin: 3px 0 6px 0;
        }
        .kosong {
            color: #4e5b73;
            font-style: italic;
            font-size: 8px;
        }
        .wrap {
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
    </style>
</head>
<body>
    @php
        $petaIsi = $laporan['peta_isi'] ?? [
            'ringkasan_utilisasi' => true,
            'status_per_ruang' => true,
            'pemakaian_luar_jadwal' => true,
            'insight' => true,
        ];
        $fmtInt = fn ($n): string => number_format((float) $n, 0, ',', '.');
        $fmt1 = fn ($n): string => number_format((float) $n, 1, ',', '.');
        $fmt2 = fn ($n): string => number_format((float) $n, 2, ',', '.');

        $periodeClean = str_replace(['—', '–'], '-', (string) $laporan['periode_label']);
        $totalSesi = (int) $laporan['ringkasan']['total_sesi'];
        $jmlR01 = (int) $laporan['ringkasan']['sesuai_jadwal'];
        $jmlR02 = (int) $laporan['ringkasan']['kosong_meski_terjadwal'];
        $jmlR03 = (int) $laporan['ringkasan']['dipakai_di_luar_jadwal'];
        $totalTerjadwal = $jmlR01 + $jmlR02;

        $pctR01 = $totalSesi > 0 ? ($jmlR01 * 100) / $totalSesi : 0.0;
        $pctR02 = $totalSesi > 0 ? ($jmlR02 * 100) / $totalSesi : 0.0;
        $pctR03 = $totalSesi > 0 ? ($jmlR03 * 100) / $totalSesi : 0.0;
        $pctSesuaiTerjadwal = $totalTerjadwal > 0 ? ($jmlR01 * 100) / $totalTerjadwal : 0.0;

        $rekapR01 = $laporan['rekap_sesuai_jadwal'] ?? [];
    @endphp

    <div class="kop">
        <h1>{{ $laporan['judul'] }}</h1>
        <p><span class="label-sumber">{{ $laporan['label_sumber'] }}</span> &nbsp; {{ $periodeClean }} &middot; {{ $laporan['ruang_label'] }}</p>
    </div>

    <div class="kaki">Smart Space Analytics Platform &middot; Teknik Informatika Politeknik Negeri Batam &middot; Dicetak {{ $laporan['tanggal_cetak'] }}</div>

    <h2>Informasi Laporan</h2>
    <table class="tipis">
        <tr><td style="width: 24%; color: #4e5b73;">Sumber data</td><td>{{ $laporan['label_sumber'] }}</td></tr>
        <tr><td style="color: #4e5b73;">Periode</td><td>{{ $periodeClean }}</td></tr>
        <tr><td style="color: #4e5b73;">Rentang tanggal</td><td>{{ $laporan['tanggal_mulai'] }} s.d. {{ $laporan['tanggal_selesai'] }}</td></tr>
        <tr><td style="color: #4e5b73;">Cakupan ruang</td><td>{{ $laporan['ruang_label'] }}</td></tr>
        <tr><td style="color: #4e5b73;">Klasifikasi terakhir dihitung</td><td>{{ $laporan['terakhir_komputasi'] ?? '-' }}</td></tr>
    </table>

    @if ($petaIsi['ringkasan_utilisasi'] ?? false)
        @if (isset($laporan['ringkasan_utilisasi']))
            @php
                $ru = $laporan['ringkasan_utilisasi'];
            @endphp
            <table class="kpi-row">
                <tr>
                    <td class="kpi-cell">
                        <div class="kpi-label">Ruangan terpilih</div>
                        <div class="kpi-val">{{ $fmtInt($ru['jumlah_ruangan']) }}</div>
                        <div class="kpi-sub">ruangan dipantau</div>
                    </td>
                    <td class="kpi-cell">
                        <div class="kpi-label">Jam terjadwal</div>
                        <div class="kpi-val">{{ $fmt1($ru['jam_terjadwal']) }} jam</div>
                        <div class="kpi-sub">{{ $fmtInt($ru['menit_terjadwal']) }} menit</div>
                    </td>
                    <td class="kpi-cell">
                        <div class="kpi-label">Jam terpakai</div>
                        <div class="kpi-val">{{ $fmt1($ru['jam_terpakai']) }} jam</div>
                        <div class="kpi-sub">{{ $fmtInt($ru['menit_terpakai']) }} menit</div>
                    </td>
                    <td class="kpi-cell">
                        <div class="kpi-label">Utilisasi gabungan</div>
                        <div class="kpi-val">{{ $ru['utilisasi_pct'] !== null ? $fmt1($ru['utilisasi_pct']).'%' : '-' }}</div>
                        <div class="kpi-sub">Kategori: {{ $ru['kategori'] !== null ? ucfirst((string) $ru['kategori']) : '-' }}</div>
                    </td>
                </tr>
            </table>
        @endif

        <h2>Ringkasan Status</h2>
        <table>
            <thead>
                <tr>
                    <th style="width: 24%;">Status</th>
                    <th class="tengah" style="width: 11%;">Kode Aturan</th>
                    <th class="angka" style="width: 11%;">Jumlah</th>
                    <th class="angka" style="width: 13%;">% dari Total</th>
                    <th style="width: 41%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="badge badge-ok">Sesuai jadwal</span></td>
                    <td class="tengah"><span class="badge badge-ok">R01</span></td>
                    <td class="angka">{{ $fmtInt($jmlR01) }}</td>
                    <td class="angka">{{ $fmt1($pctR01) }}%</td>
                    <td>Sesi terjadwal dengan durasi terisi memenuhi ambang minimum.</td>
                </tr>
                <tr>
                    <td><span class="badge badge-warn">Kosong meski terjadwal</span></td>
                    <td class="tengah"><span class="badge badge-warn">R02</span></td>
                    <td class="angka">{{ $fmtInt($jmlR02) }}</td>
                    <td class="angka">{{ $fmt1($pctR02) }}%</td>
                    <td>Sesi terjadwal dengan durasi terisi di bawah {{ $fmtInt($laporan['ambang']['empty_min_occupied_minutes']) }} menit.</td>
                </tr>
                <tr>
                    <td><span class="badge badge-bad">Dipakai di luar jadwal</span></td>
                    <td class="tengah"><span class="badge badge-bad">R03</span></td>
                    <td class="angka">{{ $fmtInt($jmlR03) }}</td>
                    <td class="angka">{{ $fmt1($pctR03) }}%</td>
                    <td>Episode tanpa jadwal resmi berdurasi minimal {{ $fmtInt($laporan['ambang']['outside_schedule_min_minutes']) }} menit.</td>
                </tr>
                <tr class="total-row">
                    <td>Total sesi dan episode</td>
                    <td class="tengah">-</td>
                    <td class="angka">{{ $fmtInt($totalSesi) }}</td>
                    <td class="angka">100,0%</td>
                    <td>{{ $fmtInt($totalTerjadwal) }} sesi terjadwal (R01 + R02) + {{ $fmtInt($jmlR03) }} episode luar jadwal (R03).</td>
                </tr>
            </tbody>
        </table>
        <p class="note-kecil">
            Persentase sesuai jadwal terhadap sesi terjadwal saja (R01 / (R01 + R02)): <strong>{{ $fmt1($pctSesuaiTerjadwal) }}%</strong> ({{ $fmtInt($jmlR01) }} dari {{ $fmtInt($totalTerjadwal) }} sesi).
            Batas kategori utilisasi: rendah {{ $laporan['ambang']['utilization_low_min'] }}-{{ $laporan['ambang']['utilization_low_max'] }}%,
            sedang {{ $laporan['ambang']['utilization_medium_min'] }}-{{ $laporan['ambang']['utilization_medium_max'] }}%,
            tinggi {{ $laporan['ambang']['utilization_high_min'] }}-{{ $laporan['ambang']['utilization_high_max'] }}%.
        </p>
    @endif

    @if ($petaIsi['insight'] ?? false)
        <h2>Kesimpulan Analisis</h2>
        @forelse ($laporan['kesimpulan']['baris'] as $kalimat)
            <p style="font-size: 8px; line-height: 1.45;">{{ $kalimat }}</p>
        @empty
            <p class="kosong">Belum ada data pada periode ini.</p>
        @endforelse
        <div class="catatan"><strong>Catatan:</strong> {{ $laporan['kesimpulan']['catatan'] }}</div>
    @endif

    @if ($petaIsi['status_per_ruang'] ?? false)
        <h2>Utilisasi per Ruang</h2>
        @php
            $totTerjadwal = 0;
            $totTerpakai = 0;
            $totSelisih = 0;
        @endphp
        <table>
            <thead>
                <tr>
                    <th style="width: 24%;">Ruangan</th>
                    <th class="angka" style="width: 16%;">Terjadwal (menit)</th>
                    <th class="angka" style="width: 16%;">Terpakai (menit)</th>
                    <th class="angka" style="width: 15%;">Selisih (menit)</th>
                    <th class="angka" style="width: 14%;">Utilisasi (%)</th>
                    <th class="tengah" style="width: 15%;">Kategori</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($laporan['utilisasi'] as $ruang)
                    @php
                        $totTerjadwal += (int) $ruang['menit_terjadwal'];
                        $totTerpakai += (int) $ruang['menit_terpakai'];
                        $totSelisih += (int) $ruang['selisih_menit'];
                        $kat = strtolower((string) ($ruang['kategori'] ?? ''));
                        $badgeKat = match ($kat) {
                            'tinggi' => 'badge-ok',
                            'sedang' => 'badge-warn',
                            'rendah' => 'badge-bad',
                            default => 'badge-netral',
                        };
                    @endphp
                    <tr>
                        <td>{{ $ruang['nama_ruangan'] }}</td>
                        <td class="angka">{{ $fmtInt($ruang['menit_terjadwal']) }}</td>
                        <td class="angka">{{ $fmtInt($ruang['menit_terpakai']) }}</td>
                        <td class="angka">{{ $fmtInt($ruang['selisih_menit']) }}</td>
                        <td class="angka">{{ $ruang['utilisasi_pct'] !== null ? $fmt2($ruang['utilisasi_pct']).'%' : '-' }}</td>
                        <td class="tengah">
                            <span class="badge {{ $badgeKat }}">{{ $ruang['kategori'] !== null ? ucfirst((string) $ruang['kategori']) : 'Tidak ada jadwal' }}</span>
                        </td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td>TOTAL</td>
                    <td class="angka">{{ $fmtInt($totTerjadwal) }}</td>
                    <td class="angka">{{ $fmtInt($totTerpakai) }}</td>
                    <td class="angka">{{ $fmtInt($totSelisih) }}</td>
                    <td class="angka">{{ $totTerjadwal > 0 ? $fmt2(($totTerpakai * 100) / $totTerjadwal).'%' : '-' }}</td>
                    <td class="tengah">Gabungan</td>
                </tr>
            </tbody>
        </table>

        <h3>1. Sesi Sesuai Jadwal (R01) - Ringkasan per Ruangan</h3>
        <p class="note-kecil">Rincian per baris sesi Sesuai Jadwal (R01) tidak dicetak penuh agar PDF tetap ringkas dan mudah dibagikan.</p>
        <table>
            <thead>
                <tr>
                    <th style="width: 28%;">Ruangan</th>
                    <th class="angka" style="width: 18%;">Sesuai Jadwal</th>
                    <th class="angka" style="width: 18%;">Total Terjadwal</th>
                    <th class="angka" style="width: 18%;">% Sesuai Jadwal</th>
                    <th class="angka" style="width: 18%;">Jam Terpakai</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekapR01 as $baris)
                    <tr>
                        <td>{{ $baris['nama_ruangan'] }}</td>
                        <td class="angka">{{ $fmtInt($baris['jumlah_sesuai_jadwal']) }}</td>
                        <td class="angka">{{ $fmtInt($baris['total_sesi_terjadwal']) }}</td>
                        <td class="angka">{{ $baris['persen_sesuai_jadwal'] !== null ? $fmt1($baris['persen_sesuai_jadwal']).'%' : '-' }}</td>
                        <td class="angka">{{ $fmt1($baris['jam_terpakai']) }} jam</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="page-break"></div>

        <h2>2. Sesi Kosong Meski Terjadwal (R02) - {{ $fmtInt(count($laporan['sesi_kosong'])) }} Sesi</h2>
        @if (count($laporan['sesi_kosong']) === 0)
            <p class="kosong">Tidak ada sesi kosong meski terjadwal pada periode ini.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th class="tengah" style="width: 13%;">Tanggal</th>
                        <th style="width: 10%;">Ruangan</th>
                        <th class="tengah" style="width: 13%;">Jam</th>
                        <th class="angka" style="width: 14%;">Terpakai / Terjadwal (menit)</th>
                        <th class="tengah" style="width: 7%;">Aturan</th>
                        <th style="width: 43%;">Penjelasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($laporan['sesi_kosong'] as $sesi)
                        <tr>
                            <td class="tengah">{{ $sesi['tanggal'] }}</td>
                            <td>{{ $sesi['ruang'] }}</td>
                            <td class="tengah">{{ $sesi['mulai'] }}-{{ $sesi['selesai'] }}</td>
                            <td class="angka">{{ $fmtInt($sesi['menit_terpakai']) }} / {{ $fmtInt($sesi['menit_terjadwal']) }}</td>
                            <td class="tengah"><span class="badge badge-warn">{{ $sesi['rule_id'] }}</span></td>
                            <td class="wrap">{{ $sesi['penjelasan'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    @if ($petaIsi['pemakaian_luar_jadwal'] ?? false)
        <div class="page-break"></div>

        <h2>3. Pemakaian di Luar Jadwal (R03) - {{ $fmtInt(count($laporan['episode_luar_jadwal'])) }} Episode</h2>
        @if (count($laporan['episode_luar_jadwal']) === 0)
            <p class="kosong">Tidak tercatat pemakaian di luar jadwal pada periode ini.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th class="tengah" style="width: 13%;">Tanggal</th>
                        <th style="width: 12%;">Ruangan</th>
                        <th class="tengah" style="width: 13%;">Jam</th>
                        <th class="angka" style="width: 12%;">Durasi (menit)</th>
                        <th class="tengah" style="width: 7%;">Aturan</th>
                        <th style="width: 43%;">Penjelasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($laporan['episode_luar_jadwal'] as $episode)
                        <tr>
                            <td class="tengah">{{ $episode['tanggal'] }}</td>
                            <td>{{ $episode['ruang'] }}</td>
                            <td class="tengah">{{ $episode['mulai'] }}-{{ $episode['selesai'] }}</td>
                            <td class="angka">{{ $fmtInt($episode['menit_terpakai']) }}</td>
                            <td class="tengah"><span class="badge badge-bad">{{ $episode['rule_id'] }}</span></td>
                            <td class="wrap">{{ $episode['penjelasan'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif
</body>
</html>
