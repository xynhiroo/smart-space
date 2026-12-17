@extends('layouts.guest', [
    'pageTitle' => 'Masuk Admin',
    'title' => 'Masuk Portal Admin',
    'subtitle' => 'Kelola data ruangan, jadwal kuliah resmi, ambang batas evaluasi, dan analitik pemanfaatan ruang.',
])

@section('portal_badge')
    <span class="inline-flex items-center gap-1.5 rounded-[6px] border border-[#E0C58F]/40 bg-[#112250] px-3 py-1 text-xs font-medium text-white">
        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.5 12.5l1.8 1.8 3.5-3.8" />
        </svg>
        <span>Portal Admin</span>
    </span>
@endsection

@section('content')
    @php
        $retryAfter = (int) session('retry_after', 0);
        $hasEmailError = $errors->has('email');
        $hasPasswordError = $errors->has('password');
        $isCredentialError = $hasEmailError && ! $hasPasswordError && $errors->first('email') === 'Email atau password salah';
        $validationErrorCount = ($hasEmailError && ! $isCredentialError ? 1 : 0) + ($hasPasswordError ? 1 : 0);
        $showTopAlert = $errors->any() && ($retryAfter > 0 || $isCredentialError || $validationErrorCount >= 2);
        $showEmailInlineError = $hasEmailError && ! $isCredentialError && $retryAfter <= 0;
    @endphp

    <form
        method="POST"
        action="{{ route('admin.login.store') }}"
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
            class="rounded-[8px] border border-ok-text/30 bg-ok-bg px-4 py-3 text-sm font-medium text-ok-text"
            style="display: none;"
        >
            <span x-text="statusMessage"></span>
        </div>

        @if ($showTopAlert)
            @if ($retryAfter > 0)
                <div x-show="remaining > 0">
                    <x-alert>
                        <p>
                            <span>Terlalu banyak percobaan. Coba lagi dalam </span><span class="tabular-nums font-semibold" aria-hidden="true" x-text="remaining">{{ $retryAfter }}</span><span class="sr-only">{{ $retryAfter }}</span><span> detik.</span>
                        </p>
                    </x-alert>
                </div>
            @else
                <x-alert>
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif
        @endif

        <x-text-input
            label="Alamat Email"
            name="email"
            type="email"
            value="{{ old('email') }}"
            autocomplete="username"
            placeholder="email@polibatam.ac.id"
            :show-error="$showEmailInlineError"
            required
            autofocus
        />

        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label for="password" class="block text-sm font-medium text-ink">
                    Kata Sandi
                    <span class="text-error" aria-hidden="true">*</span>
                    <span class="sr-only">(wajib diisi)</span>
                </label>
            </div>

            <div class="relative">
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    autocomplete="current-password"
                    required
                    placeholder="Masukkan kata sandi admin"
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    @if ($errors->has('password')) aria-describedby="password-error" @endif
                    class="block w-full min-h-[44px] rounded-[8px] border bg-surface px-3.5 py-2.5 pr-12 text-sm text-ink placeholder:text-muted transition duration-150 focus:outline-none focus:ring-2 disabled:bg-paper disabled:text-muted {{ $errors->has('password') ? 'border-error text-error focus:ring-error/20' : 'border-line focus:border-primary focus:ring-primary/20' }}"
                >

                <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex min-h-[44px] min-w-[44px] items-center justify-center rounded-r-[8px] px-3 text-muted transition hover:text-ink focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                >
                    <span class="relative block h-5 w-5" aria-hidden="true">
                        <svg
                            class="absolute inset-0 h-5 w-5 transition-all duration-200 ease-out"
                            :class="showPassword ? 'opacity-0 scale-75 rotate-12 pointer-events-none' : 'opacity-100 scale-100 rotate-0'"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg
                            class="absolute inset-0 h-5 w-5 transition-all duration-200 ease-out"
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
                <p id="password-error" class="mt-1 flex items-center gap-1 text-xs font-medium text-error" role="alert">
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="pt-2">
            <x-button
                type="submit"
                variant="primary"
                size="md"
                class="w-full min-h-[44px] justify-center bg-[#112250] hover:bg-[#0B1635] border border-[#E0C58F]/20 text-base"
                x-ref="submitButton"
                ::disabled="submitting"
                ::aria-busy="submitting.toString()"
            >
                <span x-show="!submitting">Masuk ke Panel Admin</span>
                <span x-show="submitting" style="display:none" class="inline-flex items-center gap-2">
                    <svg class="h-4 w-4 motion-safe:animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>Memproses...</span>
                </span>
            </x-button>
        </div>
    </form>
@endsection

@section('portal_switch')
    <a
        href="{{ route('mahasiswa.login') }}"
        x-on:click.prevent="if (!window.smartReducedMotion?.()) { document.body.style.transition = 'opacity 180ms ease-out'; document.body.style.opacity = '0'; setTimeout(() => { window.location.href = $el.href; }, 180); } else { window.location.href = $el.href; }"
        class="inline-flex min-h-[44px] items-center justify-center rounded-lg px-3 text-xs font-medium text-muted transition hover:text-ink hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
    >
        Bukan pengelola? Masuk ke Portal Mahasiswa
    </a>
@endsection
