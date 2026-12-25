@extends('layouts.admin', ['title' => 'Pengaturan akun'])

@section('content')
    @php
        $dasarInput = 'block w-full min-h-[44px] rounded-[8px] border bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-primary/50 transition duration-150 focus:outline-none focus:ring-2';
        $kelasNormal = 'border-line focus:border-primary focus:ring-primary/20';
        $kelasGalat = 'border-error text-error focus:border-error focus:ring-error/20';
        $galatSandiProfil = $errors->has('current_password') && old('_bagian') === 'profil';
        $galatSandiSaatIni = $errors->has('current_password') && old('_bagian') !== 'profil';
    @endphp

    <div
        class="max-w-2xl space-y-8"
        x-data="akunForm({
            nama: @js(old('nama', $admin->nama)),
            email: @js(old('email', $admin->email)),
            namaAwal: @js($admin->nama),
            emailAwal: @js($admin->email),
        })"
    >
        <div class="space-y-1">
            <h2 class="font-display text-2xl font-semibold tracking-tight text-ink">Pengaturan akun</h2>
            <p class="text-sm text-ink/70">Kelola profil dan kata sandi Anda.</p>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-kontrol border border-ok-text/30 bg-ok-bg px-4 py-3 text-sm text-ok-text">
                {{ session('status') }}
            </div>
        @endif

        {{-- Profil --}}
        <section aria-labelledby="judul-profil" class="space-y-4">
            <h2 id="judul-profil" class="font-display text-lg font-semibold text-ink">Profil</h2>

            <form
                method="POST"
                action="{{ route('admin.accounts.profile') }}"
                novalidate
                class="space-y-4"
                x-on:submit="kirim('profil', $event)"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="_bagian" value="profil">

                <x-input
                    label="Nama"
                    name="nama"
                    value="{{ old('nama', $admin->nama) }}"
                    maxlength="100"
                    autocomplete="name"
                    required
                    x-model="nama"
                />

                <x-input
                    label="Email"
                    name="email"
                    type="email"
                    value="{{ old('email', $admin->email) }}"
                    maxlength="100"
                    autocomplete="email"
                    required
                    x-model="email"
                />

                <div x-show="emailBerubah" style="display: none;" class="space-y-1.5">
                    <label for="profil-current-password" class="block text-sm font-medium text-ink">
                        Kata sandi saat ini
                        <span class="text-error" aria-hidden="true">*</span>
                        <span class="sr-only">(wajib diisi untuk mengubah email)</span>
                    </label>
                    <input
                        id="profil-current-password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        x-bind:required="emailBerubah"
                        x-bind:disabled="!emailBerubah"
                        aria-invalid="{{ $galatSandiProfil ? 'true' : 'false' }}"
                        aria-describedby="profil-current-password-info{{ $galatSandiProfil ? ' profil-current-password-error' : '' }}"
                        class="{{ $dasarInput }} {{ $galatSandiProfil ? $kelasGalat : $kelasNormal }}"
                    >
                    <p id="profil-current-password-info" class="text-xs text-primary/80">Diperlukan untuk mengubah email, demi keamanan akun.</p>
                    @if ($galatSandiProfil)
                        <p id="profil-current-password-error" class="text-xs font-medium text-error" role="alert">{{ $errors->first('current_password') }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-button type="submit" variant="primary" size="md" class="min-h-[44px]" ::disabled="menyimpan !== '' || !profilBerubah">
                        <span x-show="menyimpan !== 'profil'">Simpan profil</span>
                        <span x-show="menyimpan === 'profil'" style="display: none;" class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 motion-safe:animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span>Menyimpan profil...</span>
                        </span>
                    </x-button>
                    <p x-show="menyimpan === 'profil'" style="display: none;" role="status" class="text-sm text-ink/70">Penyimpanan berlangsung. Mohon tunggu.</p>
                </div>
            </form>
        </section>

        {{-- Ganti kata sandi --}}
        <section aria-labelledby="judul-sandi" class="space-y-4 border-t border-line pt-8">
            <h2 id="judul-sandi" class="font-display text-lg font-semibold text-ink">Ganti kata sandi</h2>

            <form
                method="POST"
                action="{{ route('admin.accounts.password') }}"
                novalidate
                class="space-y-4"
                x-on:submit="kirim('sandi', $event)"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="_bagian" value="sandi">

                <div class="space-y-1.5">
                    <label for="sandi-saat-ini" class="block text-sm font-medium text-ink">
                        Kata sandi saat ini
                        <span class="text-error" aria-hidden="true">*</span>
                        <span class="sr-only">(wajib diisi)</span>
                    </label>
                    <input
                        id="sandi-saat-ini"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        required
                        x-model="sandiSaatIni"
                        aria-invalid="{{ $galatSandiSaatIni ? 'true' : 'false' }}"
                        @if ($galatSandiSaatIni) aria-describedby="sandi-saat-ini-error" @endif
                        class="{{ $dasarInput }} {{ $galatSandiSaatIni ? $kelasGalat : $kelasNormal }}"
                    >
                    @if ($galatSandiSaatIni)
                        <p id="sandi-saat-ini-error" class="text-xs font-medium text-error" role="alert">{{ $errors->first('current_password') }}</p>
                    @endif
                </div>

                <x-input
                    label="Kata sandi baru"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    required
                    x-model="sandiBaru"
                />

                <ul class="space-y-1.5 text-sm text-ink" aria-label="Syarat kata sandi baru">
                    <li class="flex items-center gap-2">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-[4px] border" :class="cukupPanjang ? 'border-[#112250] bg-[#112250] text-white' : 'border-line bg-surface text-transparent'" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" /></svg>
                        </span>
                        <span>Minimal 8 karakter &mdash; <span x-text="cukupPanjang ? 'Terpenuhi' : 'Belum terpenuhi'"></span></span>
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-[4px] border" :class="adaHurufAngka ? 'border-[#112250] bg-[#112250] text-white' : 'border-line bg-surface text-transparent'" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" /></svg>
                        </span>
                        <span>Ada huruf dan angka &mdash; <span x-text="adaHurufAngka ? 'Terpenuhi' : 'Belum terpenuhi'"></span></span>
                    </li>
                </ul>

                <div class="space-y-1.5">
                    <x-input
                        label="Konfirmasi kata sandi baru"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                        x-model="konfirmasi"
                        x-on:blur="konfirmasiSentuh = true"
                    />
                    <p x-show="konfirmasiSalah" style="display: none;" class="text-xs font-medium text-error" role="alert">Konfirmasi tidak sama dengan kata sandi baru</p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-button type="submit" variant="primary" size="md" class="min-h-[44px]" ::disabled="menyimpan !== '' || !sandiSiap">
                        <span x-show="menyimpan !== 'sandi'">Ganti kata sandi</span>
                        <span x-show="menyimpan === 'sandi'" style="display: none;" class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 motion-safe:animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span>Mengganti kata sandi...</span>
                        </span>
                    </x-button>
                    <p x-show="menyimpan === 'sandi'" style="display: none;" role="status" class="text-sm text-ink/70">Penyimpanan berlangsung. Mohon tunggu.</p>
                </div>
            </form>
        </section>

        {{-- Sesi --}}
        <section aria-labelledby="judul-sesi" class="space-y-3 border-t border-line pt-8">
            <h2 id="judul-sesi" class="font-display text-lg font-semibold text-ink">Sesi</h2>
            <p class="text-sm text-ink/70">Keluar dari akun Admin pada perangkat ini.</p>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <x-button type="submit" variant="secondary" size="md" class="min-h-[44px]">Keluar</x-button>
            </form>
        </section>

        {{-- Konfirmasi tinggalkan halaman bila ada perubahan yang belum disimpan --}}
        <x-modal id="akun-tinggalkan-dialog" title="Tinggalkan halaman?" maxWidth="xl">
            <p class="text-sm text-ink/80">Ada perubahan yang belum disimpan. Tinggalkan halaman?</p>
            <x-slot:footer>
                <x-button type="button" variant="secondary" size="md" x-on:click="tinggalkan()">Tinggalkan</x-button>
                <x-button type="button" variant="primary" size="md" autofocus x-on:click="tetap()">Tetap di sini</x-button>
            </x-slot:footer>
        </x-modal>
    </div>

    <script>
        window.akunForm = function (awal) {
            return {
                nama: awal.nama,
                email: awal.email,
                namaAwal: awal.namaAwal,
                emailAwal: awal.emailAwal,
                sandiSaatIni: '',
                sandiBaru: '',
                konfirmasi: '',
                konfirmasiSentuh: false,
                menyimpan: '',
                lewati: false,
                tujuan: null,
                sebelumKeluar: null,
                klikTautan: null,
                setelahTampil: null,

                get emailBerubah() {
                    return this.email.trim().toLowerCase() !== this.emailAwal.toLowerCase();
                },
                get profilBerubah() {
                    return this.nama.trim() !== this.namaAwal.trim() || this.emailBerubah;
                },
                get cukupPanjang() {
                    return this.sandiBaru.length >= 8;
                },
                get adaHurufAngka() {
                    return /[A-Za-z]/.test(this.sandiBaru) && /\d/.test(this.sandiBaru);
                },
                get konfirmasiCocok() {
                    return this.konfirmasi !== '' && this.konfirmasi === this.sandiBaru;
                },
                get konfirmasiSalah() {
                    return this.konfirmasiSentuh && this.konfirmasi !== '' && this.konfirmasi !== this.sandiBaru;
                },
                get sandiSiap() {
                    return this.sandiSaatIni !== '' && this.cukupPanjang && this.adaHurufAngka && this.konfirmasiCocok;
                },
                get adaPerubahan() {
                    return this.profilBerubah || this.sandiSaatIni !== '' || this.sandiBaru !== '' || this.konfirmasi !== '';
                },

                init() {
                    this.sebelumKeluar = (e) => {
                        if (this.adaPerubahan && !this.lewati && this.menyimpan === '') {
                            e.preventDefault();
                            e.returnValue = '';
                        }
                    };
                    this.klikTautan = (e) => {
                        const tautan = e.target.closest('a[href]');
                        if (!tautan || !this.adaPerubahan || this.lewati || this.menyimpan !== '') {
                            return;
                        }
                        if (tautan.target === '_blank' || tautan.hasAttribute('download') || e.ctrlKey || e.metaKey || e.shiftKey) {
                            return;
                        }
                        const url = new URL(tautan.href, window.location.href);
                        if (url.origin === window.location.origin && url.pathname === window.location.pathname) {
                            return;
                        }
                        e.preventDefault();
                        this.tujuan = tautan.href;
                        document.getElementById('akun-tinggalkan-dialog').showModal();
                    };
                    this.setelahTampil = (e) => {
                        if (e.persisted) {
                            this.menyimpan = '';
                        }
                    };
                    window.addEventListener('beforeunload', this.sebelumKeluar);
                    document.addEventListener('click', this.klikTautan, true);
                    window.addEventListener('pageshow', this.setelahTampil);
                },
                destroy() {
                    window.removeEventListener('beforeunload', this.sebelumKeluar);
                    document.removeEventListener('click', this.klikTautan, true);
                    window.removeEventListener('pageshow', this.setelahTampil);
                },

                kirim(bagian, event) {
                    if (this.menyimpan !== '') {
                        event.preventDefault();
                        return;
                    }
                    this.menyimpan = bagian;
                },
                tinggalkan() {
                    this.lewati = true;
                    window.location.href = this.tujuan;
                },
                tetap() {
                    this.tujuan = null;
                    document.getElementById('akun-tinggalkan-dialog').close();
                },
            };
        };
    </script>
@endsection
