@extends('layouts.guest', [
    'pageTitle' => 'Masuk Mahasiswa',
    'title' => 'Masuk Portal Mahasiswa',
    'subtitle' => 'Periksa status ketersediaan ruang kelas dan laboratorium menggunakan akun simulasi Learning (NIM dan kata sandi).',
])

@section('portal_badge')
    <span class="inline-flex items-center gap-1.5 rounded-[6px] border border-white/25 bg-[#3C507D]/40 px-3 py-1 text-xs font-medium text-white">
        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 12v5c3 2.5 9 2.5 12 0v-5" />
        </svg>
        <span>Portal Mahasiswa</span>
    </span>
@endsection

@section('content')
    @php
        $retryAfter = (int) session('retry_after', 0);
        $hasNimError = $errors->has('nim');
        $hasPasswordError = $errors->has('password');
        $isCredentialError = $hasNimError && ! $hasPasswordError && $errors->first('nim') === 'NIM atau password salah';
        $validationErrorCount = ($hasNimError && ! $isCredentialError ? 1 : 0) + ($hasPasswordError ? 1 : 0);
        $showTopAlert = $errors->any() && ($retryAfter > 0 || $isCredentialError || $validationErrorCount >= 2);
        $showNimInlineError = $hasNimError && ! $isCredentialError && $retryAfter <= 0;
    @endphp

    <form
        method="POST"
        action="{{ route('mahasiswa.login.store') }}"
        class="space-y-5"
        x-data="{
            showPassword: false,
            submitting: false,
            retryAfter: {{ $retryAfter }},
            remaining: {{ $retryAfter }},
            deadline: 0,
            timer: null,
            statusMessage: '',
            statusTimeout: null,
            pageShowHandler: null,

            init() {
                this.pageShowHandler = () => {
                    this.submitting = false;
                    if (this.$refs.submitButton) {
                        this.$refs.submitButton.disabled = false;
                        this.$refs.submitButton.setAttribute('aria-busy', 'false');
                    }
                };
                window.addEventListener('pageshow', this.pageShowHandler);
                if (this.retryAfter > 0) {
                    this.deadline = Date.now() + (this.retryAfter * 1000);
                    this.updateCountdown();
                    this.timer = setInterval(() => {
                        this.updateCountdown();
                    }, 1000);
                }
            },

            updateCountdown() {
                const diff = Math.max(0, Math.ceil((this.deadline - Date.now()) / 1000));
                this.remaining = diff;

                if (diff <= 0) {
                    this.clearTimer();
                    this.statusMessage = 'Batas tunggu selesai. Silakan coba masuk kembali.';
                    this.$nextTick(() => {
                        document.getElementById('password')?.focus();
                    });
                    this.statusTimeout = setTimeout(() => {
                        this.statusMessage = '';
                    }, 4000);
                }
            },

            clearTimer() {
                if (this.timer) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
            },

            destroy() {
                window.removeEventListener('pageshow', this.pageShowHandler);
                this.clearTimer();
                if (this.statusTimeout) {
                    clearTimeout(this.statusTimeout);
                }
            }
        }"
        x-on:submit="if (submitting) { $event.preventDefault(); return; } if ($el.checkValidity()) { submitting = true; $refs.submitButton.disabled = true; $refs.submitButton.setAttribute('aria-busy', 'true'); }"
    >
        @csrf

        {{-- Pesan status selesai hitung mundur batas percobaan --}}
        <div
            x-show="statusMessage"
            x-transition
            role="status"
            class="rounded-[8px] border border-[#6EE7B7]/40 bg-[#064E3B]/85 px-4 py-3 text-sm font-medium text-[#D1FAE5]"
            style="display: none;"
        >
            <span x-text="statusMessage"></span>
        </div>

        @if ($showTopAlert)
            @if ($retryAfter > 0)
                <div x-show="remaining > 0">
                    <x-alert :dark="true">
                        <p>
                            <span>Terlalu banyak percobaan. Coba lagi dalam </span><span class="tabular-nums font-semibold" aria-hidden="true" x-text="remaining">{{ $retryAfter }}</span><span class="sr-only">{{ $retryAfter }}</span><span> detik.</span>
                        </p>
                    </x-alert>
                </div>
            @else
                <x-alert :dark="true">
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif
        @endif

        <x-text-input
            label="NIM"
            name="nim"
            value="{{ old('nim') }}"
            autocomplete="username"
            enterkeyhint="next"
            placeholder="Masukkan NIM Anda"
            variant="auth-dark"
            accent="blue"
            :show-error="$showNimInlineError"
            required
            autofocus
            inputmode="numeric"
            class="tabular-nums"
        />

        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label for="password" class="block text-xs font-medium text-white/85">
                    Kata Sandi
                    <span class="text-[#FCA5A5]" aria-hidden="true">*</span>
                    <span class="sr-only">(wajib diisi)</span>
                </label>
            </div>

            <div class="relative">
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    autocomplete="current-password"
                    enterkeyhint="go"
                    required
                    placeholder="Masukkan kata sandi mahasiswa"
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    @if ($errors->has('password')) aria-describedby="password-error" @endif
                    class="auth-underline-input auth-underline-blue block w-full min-h-[44px] rounded-none border-0 border-b bg-transparent px-0 py-2.5 pr-12 text-sm text-white placeholder:text-white/55 transition duration-150 focus:outline-none focus:ring-0 disabled:opacity-50 {{ $errors->has('password') ? 'auth-underline-error' : '' }}"
                >

                <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex min-h-[44px] min-w-[44px] items-center justify-center rounded-md text-white/80 transition hover:text-white focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white/80"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                >
                    <span class="relative block h-5 w-5" aria-hidden="true">
                        <svg
                            class="absolute inset-0 h-5 w-5 transition-all duration-200 ease-out motion-reduce:transition-none"
                            :class="showPassword ? 'opacity-0 scale-75 rotate-12 pointer-events-none' : 'opacity-100 scale-100 rotate-0'"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg
                            class="absolute inset-0 h-5 w-5 transition-all duration-200 ease-out motion-reduce:transition-none"
                            :class="showPassword ? 'opacity-100 scale-100 rotate-0' : 'opacity-0 scale-75 -rotate-12 pointer-events-none'"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                        </svg>
                    </span>
                </button>
            </div>

            @error('password')
                <p id="password-error" class="mt-1 flex items-center gap-1 text-xs font-medium text-[#FECACA]" role="alert">
                    <svg class="h-3.5 w-3.5 shrink-0 text-[#F87171]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="pt-3">
            <button
                type="submit"
                x-ref="submitButton"
                :disabled="submitting"
                :aria-busy="submitting.toString()"
                class="inline-flex w-full min-h-[44px] items-center justify-center rounded-md border border-white/15 bg-[#3C507D] px-4 py-2.5 text-base font-semibold text-white transition-all duration-150 hover:bg-[#4B6399] motion-safe:active:scale-[0.98] focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white/90 disabled:cursor-not-allowed disabled:opacity-60 select-none"
            >
                <span x-show="!submitting">Masuk Mahasiswa</span>
                <span x-show="submitting" style="display:none" class="inline-flex items-center gap-2">
                    <svg class="h-4 w-4 motion-safe:animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>Memproses...</span>
                </span>
            </button>
        </div>
    </form>
@endsection

@section('portal_switch')
    <p class="inline-flex flex-wrap items-center justify-center gap-x-1 text-xs text-white/75">
        <span>Pengelola fasilitas?</span>
        <a
            href="{{ route('admin.login') }}"
            x-on:click.prevent="if (!window.smartReducedMotion?.()) { document.body.style.transition = 'opacity 180ms ease-out'; document.body.style.opacity = '0'; setTimeout(() => { window.location.href = $el.href; }, 180); } else { window.location.href = $el.href; }"
            class="inline-flex min-h-[44px] items-center rounded-md px-1 font-medium text-[#93C5FD] underline underline-offset-4 transition hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80 focus-visible:ring-offset-2 focus-visible:ring-offset-[#0B1633]"
        >
            Masuk ke Portal Admin
        </a>
    </p>
@endsection
