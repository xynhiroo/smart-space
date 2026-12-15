@extends('layouts.mahasiswa', ['title' => 'Status Ruangan'])

@section('content')
    <div class="space-y-6" x-data="statusRuang('{{ route('mahasiswa.ruangan.daftar') }}')">
        <div class="space-y-2 pb-4 border-b border-line">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold font-display text-ink tracking-tight">Status Ruangan</h1>
                <span class="inline-flex items-center rounded-chip bg-warn-bg px-2.5 py-1 text-xs font-semibold text-warn-text">Data simulasi</span>
            </div>
            <p class="text-sm text-ink/70">Lihat apakah ruang kosong atau terisi tanpa perlu datang ke lokasi. Status dibaca dari slot okupansi 10 menit terkini dan diperbarui otomatis.</p>
            <p class="text-xs text-ink/60">Informasi saja. Peminjaman ruang dilakukan melalui PENRU atau TU.</p>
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
            action="{{ route('mahasiswa.home') }}"
            x-ref="form"
            x-on:submit.prevent="muat(true)"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end"
        >
            <x-input
                label="Cari ruangan"
                name="cari"
                type="search"
                :value="$filter['cari']"
                maxlength="50"
                autocomplete="off"
                placeholder="Contoh: GU 701"
                x-on:input.debounce.400ms="muat(true)"
            />

            <div class="space-y-1.5">
                <label for="lokasi" class="block text-sm font-medium text-ink">Gedung atau lantai</label>
                <select id="lokasi" name="lokasi" x-on:change="muat(true)" class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:border-primary focus:ring-primary/20">
                    <option value="">Semua lokasi</option>
                    @foreach ($pilihan_lokasi as $kunci => $label)
                        <option value="{{ $kunci }}" @selected((string) $filter['lokasi'] === (string) $kunci)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="status" class="block text-sm font-medium text-ink">Status</label>
                <select id="status" name="status" x-on:change="muat(true)" class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:border-primary focus:ring-primary/20">
                    <option value="">Semua status</option>
                    @foreach (\App\Services\StatusRuangService::LABEL_STATUS as $kunci => $label)
                        <option value="{{ $kunci }}" @selected((string) $filter['status'] === (string) $kunci)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-3">
                <x-button type="submit" variant="primary">Terapkan</x-button>
                <a href="{{ route('mahasiswa.home') }}" class="inline-flex min-h-[44px] items-center px-2 text-sm font-medium text-primary hover:text-ink focus:outline-none focus:underline">Atur ulang</a>
            </div>
        </form>

        <div x-show="galat" style="display: none;">
            <x-error-state
                title="Data tidak dapat dimuat"
                message="Pembaruan gagal. Data yang tampil mungkin belum terbaru. Periksa koneksi Anda lalu coba lagi."
            >
                <x-slot:action>
                    <x-button type="button" variant="danger" x-on:click="muat(true)">Coba lagi</x-button>
                </x-slot:action>
            </x-error-state>
        </div>

        <div x-show="memuat" style="display: none;" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-hidden="true">
            <x-skeleton type="card" />
            <x-skeleton type="card" />
            <x-skeleton type="card" />
        </div>

        <div x-ref="isi" aria-live="polite" x-bind:aria-busy="memuat ? 'true' : 'false'" x-show="!memuat">
            @include('mahasiswa.partials.daftar-ruang')
        </div>
    </div>

    <script>
        window.statusRuang = function (urlDaftar) {
            return {
                memuat: false,
                galat: false,
                sedangMuat: false,
                init() {
                    setInterval(() => this.muat(false), 30000);
                },
                async muat(tampilkanMemuat) {
                    if (this.sedangMuat) {
                        return;
                    }

                    const params = new URLSearchParams(new FormData(this.$refs.form));
                    Array.from(params.keys()).forEach((kunci) => {
                        if (params.get(kunci) === '') {
                            params.delete(kunci);
                        }
                    });
                    const kueri = params.toString() ? '?' + params.toString() : '';

                    this.sedangMuat = true;
                    this.memuat = tampilkanMemuat;

                    try {
                        const respons = await fetch(urlDaftar + kueri, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                            credentials: 'same-origin',
                        });

                        if (!respons.ok || respons.redirected) {
                            throw new Error('Pembaruan gagal');
                        }

                        this.$refs.isi.innerHTML = await respons.text();
                        this.galat = false;
                        history.replaceState(null, '', window.location.pathname + kueri);
                    } catch (e) {
                        this.galat = true;
                    } finally {
                        this.memuat = false;
                        this.sedangMuat = false;
                    }
                },
            };
        };
    </script>
@endsection
