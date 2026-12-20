@extends('layouts.admin', ['title' => 'Data Ruangan'])

@section('content')
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold font-display text-ink tracking-tight">Data Ruangan</h1>
                <p class="text-sm text-ink/70 mt-1">Kelola daftar master ruangan fisik perkuliahan dan laboratorium.</p>
            </div>
            <a href="{{ route('admin.rooms.create') }}" class="inline-flex items-center justify-center gap-2 rounded-kontrol bg-primary px-4 py-2.5 text-sm font-medium text-surface hover:bg-ink focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors min-h-[44px]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah ruangan
            </a>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-kontrol border border-ok-text/30 bg-ok-bg px-4 py-3 text-sm text-ok-text flex items-center gap-3">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div>
                <x-alert>
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            </div>
        @endif

        {{-- Pencarian & Filter Kondisi Ruangan --}}
        <form
            method="GET"
            action="{{ route('admin.rooms.index') }}"
            data-live-filter="true"
            class="rounded-panel border border-line bg-surface p-4 shadow-xs"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-4 sm:items-end">
                <x-input
                    label="Cari ruangan atau lokasi"
                    name="cari"
                    type="search"
                    :value="$cari ?? ''"
                    placeholder="Contoh: GU 702 atau Lantai 7"
                    autocomplete="off"
                />

                <div class="space-y-1.5">
                    <label for="filter-status-ruangan" class="block text-sm font-medium text-ink">Kondisi ruangan</label>
                    <select
                        id="filter-status-ruangan"
                        name="status"
                        class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:border-primary focus:ring-primary/20"
                    >
                        <option value="">Semua Kondisi</option>
                        <option value="tersedia" @selected(($statusFilter ?? '') === 'tersedia')>Tersedia</option>
                        <option value="tidak_tersedia" @selected(($statusFilter ?? '') === 'tidak_tersedia')>Tidak Tersedia</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2 lg:col-span-2">
                    <x-button type="submit" variant="primary" size="md">
                        Terapkan
                    </x-button>
                    @if (($cari ?? '') !== '' || ($statusFilter ?? '') !== '')
                        <a
                            href="{{ route('admin.rooms.index') }}" data-live-reset="true"
                            class="inline-flex min-h-[44px] items-center rounded-kontrol px-3 text-sm font-medium text-primary hover:text-ink hover:underline"
                        >
                            Atur ulang
                        </a>
                    @endif
                </div>
            </div>
        </form>


        <div id="rooms-results-wrapper" class="relative">
            <div id="rooms-reload-skeleton" class="pointer-events-none absolute inset-0 z-20 rounded-panel bg-surface/90 p-1 opacity-0 transition-opacity duration-200" aria-hidden="true" hidden>
                <x-skeleton type="rooms-table" count="5" />
            </div>
            <div id="rooms-results">@include('admin.rooms._table')</div>
            <div id="rooms-error" class="mt-3 rounded-[8px] border border-error/30 bg-error/5 p-4 text-sm text-error" role="alert" hidden>
                <p>Data belum dapat dimuat. Periksa koneksi Anda, lalu coba lagi.</p>
                <button type="button" data-retry class="mt-2 inline-flex min-h-[44px] items-center rounded-[6px] border border-error/30 px-3 font-medium hover:bg-error/10">Coba lagi</button>
            </div>
        </div>
    </div>
        <script>
            (() => {
                const form = document.querySelector('[data-live-filter]');
                const results = document.getElementById('rooms-results');
                const wrapper = document.getElementById('rooms-results-wrapper');
                const skeleton = document.getElementById('rooms-reload-skeleton');
                const errorBox = document.getElementById('rooms-error');
                if (!form || !results || !wrapper || !skeleton || !errorBox) return;

                let requestController = null;
                let debounceTimer = null;
                let lastUrl = new URL(window.location.href);

                const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const showSkeleton = () => {
                    const reduce = reducedMotion();
                    skeleton.hidden = false;
                    skeleton.classList.toggle('transition-none', reduce);
                    if (reduce) skeleton.classList.remove('opacity-0');
                    else requestAnimationFrame(() => skeleton.classList.remove('opacity-0'));
                    results.setAttribute('aria-busy', 'true');
                };
                const hideSkeleton = () => {
                    const reduce = reducedMotion();
                    skeleton.classList.toggle('transition-none', reduce);
                    skeleton.classList.add('opacity-0');
                    results.removeAttribute('aria-busy');
                    window.setTimeout(() => { skeleton.hidden = true; }, reduce ? 0 : 220);
                };
                const makeFormUrl = () => {
                    const url = new URL(form.action, window.location.origin);
                    const data = new FormData(form);
                    for (const [key, value] of data.entries()) {
                        const normalized = String(value).trim();
                        if (normalized) url.searchParams.set(key, normalized);
                    }
                    url.searchParams.delete('page');
                    return url;
                };
                const refresh = async (url = makeFormUrl()) => {
                    if (requestController) requestController.abort();
                    requestController = new AbortController();
                    const activeController = requestController;
                    lastUrl = new URL(url.toString(), window.location.origin);
                    errorBox.hidden = true;
                    showSkeleton();
                    try {
                        const response = await fetch(lastUrl, {
                            signal: activeController.signal,
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                        });
                        if (!response.ok) throw new Error('Permintaan gagal');
                        results.innerHTML = await response.text();
                        window.Alpine?.initTree(results);
                        window.history.replaceState({}, '', lastUrl);
                        errorBox.hidden = true;
                    } catch (error) {
                        if (error.name !== 'AbortError') errorBox.hidden = false;
                    } finally {
                        if (requestController === activeController) {
                            requestController = null;
                            hideSkeleton();
                        }
                    }
                };

                const showInitialSkeleton = () => {
                    if (reducedMotion()) return;
                    showSkeleton();
                    window.setTimeout(() => { if (!requestController) hideSkeleton(); }, 300);
                };
                if (document.readyState === 'complete') showInitialSkeleton();
                else window.addEventListener('load', showInitialSkeleton, { once: true });
                window.setTimeout(() => { if (!requestController) hideSkeleton(); }, 1500);

                form.addEventListener('submit', (event) => { event.preventDefault(); refresh(); });
                form.querySelector('[name="cari"]')?.addEventListener('input', () => {
                    window.clearTimeout(debounceTimer);
                    debounceTimer = window.setTimeout(() => refresh(), 300);
                });
                form.querySelectorAll('select').forEach((select) => select.addEventListener('change', () => refresh()));

                document.addEventListener('click', (event) => {
                    const reset = event.target.closest('[data-live-reset]');
                    if (reset && form.contains(reset)) {
                        event.preventDefault();
                        form.querySelector('[name=\"cari\"]').value = '';
                        form.querySelectorAll('select').forEach((select) => { select.value = ''; });
                        refresh(new URL(reset.href, window.location.origin));
                        return;
                    }
                    const retry = event.target.closest('#rooms-error [data-retry]');
                    if (retry) { refresh(lastUrl); return; }
                    const pageLink = event.target.closest('#rooms-results nav a[href], #rooms-results .pagination a[href]');
                    if (pageLink) {
                        event.preventDefault();
                        refresh(new URL(pageLink.href, window.location.origin));
                    }
                });

                wrapper.addEventListener('click', (event) => {
                    const action = event.target.closest('[data-row-action][data-row-id]');
                    if (!action || !wrapper.contains(action)) return;
                    const dialog = document.getElementById(`${action.dataset.rowAction}-room-${action.dataset.rowId}`);
                    if (dialog?.showModal) dialog.showModal();
                });
            })();
        </script>
    @endsection
