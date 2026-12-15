@props([
    'type' => 'success', // success | error | warning | info
    'message' => null,
    'important' => false,
])

@php
    $sessionType = session('status_type', $type);
    $initialText = $message ?? session('status') ?? session('success') ?? session('error');

    if (session()->has('error')) {
        $initialType = 'error';
    } elseif (in_array($sessionType, ['error', 'warning', 'info', 'success'], true)) {
        $initialType = $sessionType;
    } else {
        $initialType = 'success';
    }

    $initialImportant = (bool) ($important || session('status_important', false) || in_array($initialType, ['error', 'warning'], true));
    $initialDuration = $initialType === 'error' ? 0 : ($initialImportant ? 8000 : 5000);
@endphp

<div
    role="region"
    aria-label="Notifikasi sistem"
    class="pointer-events-none fixed top-5 left-1/2 z-50 w-[min(92vw,32rem)] -translate-x-1/2"
    x-data="{
        show: {{ $initialText ? 'true' : 'false' }},
        type: @js($initialType),
        text: @js($initialText ?? ''),
        important: {{ $initialImportant ? 'true' : 'false' }},
        duration: {{ $initialDuration }},
        remainingMs: {{ $initialDuration }},
        progressPct: 100,
        paused: false,
        undoLabel: '',
        undoEvent: '',
        timerId: null,
        lastTick: 0,

        init() {
            if (this.show && this.duration > 0) {
                this.startTimer();
            }
        },

        openToast(detail) {
            this.stopTimer();
            this.type = detail.type || 'info';
            this.text = detail.message || '';
            this.important = Boolean(detail.important || this.type === 'error' || this.type === 'warning');
            this.undoLabel = detail.undoLabel || '';
            this.undoEvent = detail.undoEvent || '';
            this.duration = typeof detail.duration === 'number'
                ? detail.duration
                : (this.type === 'error' ? 0 : (this.important ? 8000 : 5000));
            this.remainingMs = this.duration;
            this.progressPct = 100;
            this.paused = false;
            this.show = Boolean(this.text);

            if (this.show && this.duration > 0) {
                this.startTimer();
            }
        },

        startTimer() {
            this.stopTimer();
            this.lastTick = performance.now();
            this.timerId = setInterval(() => {
                if (this.paused || this.duration <= 0) {
                    this.lastTick = performance.now();
                    return;
                }
                const now = performance.now();
                const delta = now - this.lastTick;
                this.lastTick = now;
                this.remainingMs = Math.max(0, this.remainingMs - delta);
                this.progressPct = Math.max(0, (this.remainingMs / this.duration) * 100);
                if (this.remainingMs <= 0) {
                    this.closeToast();
                }
            }, 50);
        },

        stopTimer() {
            if (this.timerId) {
                clearInterval(this.timerId);
                this.timerId = null;
            }
        },

        closeToast() {
            this.stopTimer();
            this.show = false;
        },

        triggerUndo() {
            if (this.undoEvent) {
                window.dispatchEvent(new CustomEvent(this.undoEvent));
            }
            this.closeToast();
        }
    }"
    @smart-toast.window="openToast($event.detail)"
>
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-3 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
        @mouseenter="paused = true"
        @mouseleave="paused = false; lastTick = performance.now()"
        @focusin="paused = true"
        @focusout="paused = false; lastTick = performance.now()"
        :role="important ? 'alert' : 'status'"
        :aria-live="important ? 'assertive' : 'polite'"
        class="pointer-events-auto relative overflow-hidden rounded-[10px] border bg-surface text-ink shadow-[var(--shadow-toast)]"
        :class="{
            'border-error/60 border-l-4 border-l-[#B3261E]': type === 'error',
            'border-[#E0C58F] border-l-4 border-l-[#E0C58F]': type === 'warning' || (important && type !== 'error'),
            'border-ok-text/40': type === 'success' && !important,
            'border-line': type === 'info' && !important
        }"
        @if (! $initialText) style="display: none;" @endif
    >
        <div class="flex items-start gap-3 p-4">
            {{-- Ikon Status --}}
            <div
                class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full"
                :class="{
                    'bg-bad-bg text-bad-text animate-attention-once': type === 'error',
                    'bg-warn-bg text-warn-text animate-attention-once': type === 'warning' || (important && type !== 'error'),
                    'bg-ok-bg text-ok-text': type === 'success' && !important,
                    'bg-paper text-ink border border-line': type === 'info' && !important
                }"
                aria-hidden="true"
            >
                <svg x-show="type === 'error'" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: none;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                <svg x-show="type === 'warning' || (important && type !== 'error')" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: none;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <svg x-show="type === 'success' && !important" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <svg x-show="type === 'info' && !important" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: none;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>

            {{-- Isi Pesan & Lencana Urgensi --}}
            <div class="min-w-0 flex-1 space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        x-show="important"
                        class="inline-flex items-center rounded-[4px] px-2 py-0.5 text-[10px] font-bold tracking-wide"
                        :class="type === 'error' ? 'bg-[#B3261E] text-white' : 'bg-[#E0C58F] text-[#112250]'"
                        style="display: none;"
                    >
                        PENTING
                    </span>
                    <p class="text-sm font-medium text-ink leading-snug" x-text="text">{{ $initialText }}</p>
                </div>

                <div x-show="undoLabel" class="pt-0.5" style="display: none;">
                    <button
                        type="button"
                        @click="triggerUndo()"
                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[6px] border border-[#112250] bg-[#112250] px-3 py-1.5 text-xs font-medium text-white transition hover:bg-[#1B326E] focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                        x-text="undoLabel"
                    ></button>
                </div>
            </div>

            {{-- Tombol Tutup --}}
            <button
                type="button"
                class="flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-[6px] p-1 text-muted hover:bg-paper hover:text-ink focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                @click="closeToast()"
                aria-label="Tutup notifikasi"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Bilah Progres Waktu --}}
        <div x-show="duration > 0" class="h-1 w-full bg-paper" aria-hidden="true">
            <div
                class="h-full transition-[width] duration-75 ease-linear"
                :class="important ? 'bg-[#E0C58F]' : 'bg-[#112250]'"
                :style="`width: ${progressPct}%`"
            ></div>
        </div>
    </div>
</div>
