@extends('layouts.admin', ['title' => 'Laporan'])

@section('content')
    <div class="space-y-6" x-data="laporanForm()">
        <div class="space-y-2 border-b border-line pb-4">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="font-display text-xl font-semibold tracking-tight text-ink">Unduh Laporan Analitik</h2>
                <span class="inline-flex items-center rounded-[4px] border border-[#E0C58F] bg-[#E0C58F]/40 px-2.5 py-1 text-xs font-semibold text-[#112250]">Data simulasi</span>
            </div>
            <p class="max-w-2xl text-sm text-ink/70">
                Laporan memuat ringkasan status, utilisasi per ruang, daftar sesi kosong meski terjadwal, dan pemakaian di luar jadwal.
                Rentang maksimal satu semester. Kesimpulan otomatis hanya tersedia untuk laporan seluruh ruang.
            </p>
        </div>

        @if ($errors->any())
            <x-alert>
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form
            method="GET"
            action="{{ route('admin.reports.download') }}"
            x-ref="form"
            x-on:submit.prevent="unduh($event)"
            class="max-w-2xl space-y-5 rounded-[12px] border border-line bg-surface p-5 shadow-xs"
        >
            <div class="space-y-1.5">
                <label for="periode" class="block text-sm font-medium text-ink">Periode</label>
                <select id="periode" name="periode" x-model="periode" class="block min-h-[44px] w-full rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="semester">Semester berjalan</option>
                    <option value="7_hari">7 hari terakhir</option>
                    <option value="hari_ini">Hari ini</option>
                    <option value="kustom">Rentang kustom</option>
                </select>
            </div>

            <div x-show="periode === 'kustom'" style="display: none;" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-input label="Tanggal mulai" name="tanggal_mulai" type="date" :value="old('tanggal_mulai')" x-bind:required="periode === 'kustom'" />
                <x-input label="Tanggal selesai" name="tanggal_selesai" type="date" :value="old('tanggal_selesai')" x-bind:required="periode === 'kustom'" />
            </div>

            <div class="space-y-1.5">
                <label for="room_id" class="block text-sm font-medium text-ink">Ruang</label>
                <select id="room_id" name="room_id" class="block min-h-[44px] w-full rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">Semua ruang</option>
                    @foreach ($ruang as $item)
                        <option value="{{ $item->id }}" @selected((string) old('room_id') === (string) $item->id)>{{ $item->nama_ruangan }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-line pt-4">
                <button type="submit" name="format" value="xlsx" x-bind:disabled="membuat" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-kontrol bg-primary px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-ink focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                    Unduh Excel (.xlsx)
                </button>
                <button type="submit" name="format" value="pdf" x-bind:disabled="membuat" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-kontrol border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-paper focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                    Unduh PDF
                </button>
                <span x-show="membuat" style="display: none;" class="text-sm text-ink/70">Menyiapkan laporan...</span>
            </div>

            <div aria-live="polite" class="min-h-[1.25rem] text-sm">
                <p x-show="berhasil" style="display: none;" class="font-medium text-ok-text" x-text="berhasil"></p>
                <p x-show="galat" style="display: none;" class="font-medium text-bad-text" role="alert" x-text="galat"></p>
            </div>
        </form>
    </div>

    <script>
        window.laporanForm = function () {
            return {
                periode: 'semester',
                membuat: false,
                berhasil: '',
                galat: '',
                async unduh(event) {
                    if (this.membuat) {
                        return;
                    }

                    this.membuat = true;
                    this.berhasil = '';
                    this.galat = '';

                    const data = event.submitter ? new FormData(this.$refs.form, event.submitter) : new FormData(this.$refs.form);
                    const params = new URLSearchParams(data);
                    Array.from(params.keys()).forEach((kunci) => {
                        if (params.get(kunci) === '') {
                            params.delete(kunci);
                        }
                    });

                    try {
                        const respons = await fetch(this.$refs.form.action + '?' + params.toString(), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                        });

                        if (respons.status === 422) {
                            const isi = await respons.json();
                            this.galat = Object.values(isi.errors || {}).flat().join(' ');
                            return;
                        }

                        if (!respons.ok) {
                            throw new Error('Gagal membuat laporan');
                        }

                        const cocok = /filename="?([^";]+)"?/.exec(respons.headers.get('Content-Disposition') || '');
                        const nama = cocok ? cocok[1] : 'laporan-smart-space';
                        const blob = await respons.blob();
                        const alamat = URL.createObjectURL(blob);
                        const tautan = document.createElement('a');
                        tautan.href = alamat;
                        tautan.download = nama;
                        document.body.appendChild(tautan);
                        tautan.click();
                        tautan.remove();
                        URL.revokeObjectURL(alamat);

                        this.berhasil = 'Laporan siap. Unduhan dimulai.';
                    } catch (e) {
                        this.galat = 'Laporan gagal dibuat. Periksa koneksi lalu coba lagi.';
                    } finally {
                        this.membuat = false;
                    }
                },
            };
        };
    </script>
@endsection
