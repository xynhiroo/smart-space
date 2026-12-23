@extends('layouts.admin', ['title' => 'Data Ruangan'])

@php
    $reopenModalConfig = [
        'hasErrors' => $errors->any() && old('_modal_mode') !== null,
        'mode' => old('_modal_mode', 'create'),
        'action' => old('_modal_action', route('admin.rooms.store')),
        'form' => [
            'id' => old('_modal_room_id', ''),
            'nama_ruangan' => old('nama_ruangan', ''),
            'kapasitas' => old('kapasitas', ''),
            'lokasi' => old('lokasi', ''),
            'status' => old('status', 'tersedia'),
        ],
    ];
    $roomManagerConfig = [
        'storeUrl' => route('admin.rooms.store'),
        'indexUrl' => route('admin.rooms.index'),
        'reopen' => $reopenModalConfig,
    ];
@endphp

@section('content')
    <div
        x-data="roomManagement({{ Js::from($roomManagerConfig) }})"
        class="space-y-6"
    >
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold font-display text-ink tracking-tight">Data Ruangan</h1>
                <p class="text-sm text-ink/70 mt-1">Kelola daftar master ruangan fisik perkuliahan dan laboratorium.</p>
            </div>
            <button
                type="button"
                @click="openCreate()"
                class="inline-flex items-center justify-center gap-2 rounded-kontrol bg-[#112250] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#1B326E] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] focus-visible:ring-offset-2 transition-colors min-h-[44px]"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah ruangan
            </button>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-kontrol border border-ok-text/30 bg-ok-bg px-4 py-3 text-sm text-ok-text flex items-center gap-3">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any() && old('_modal_mode') === null)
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
            x-ref="filterForm"
            @submit.prevent="refreshTable()"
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
                    @input.debounce.300ms="refreshTable()"
                />

                <div class="space-y-1.5">
                    <label for="filter-status-ruangan" class="block text-sm font-medium text-ink">Kondisi ruangan</label>
                    <select
                        id="filter-status-ruangan"
                        name="status"
                        @change="refreshTable()"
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
                            href="{{ route('admin.rooms.index') }}"
                            data-live-reset="true"
                            @click.prevent="resetFilters($el.href)"
                            class="inline-flex min-h-[44px] items-center rounded-kontrol px-3 text-sm font-medium text-primary hover:text-ink hover:underline"
                        >
                            Atur ulang
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div id="rooms-results-wrapper" x-ref="resultsWrapper" class="relative">
            <div
                id="rooms-reload-skeleton"
                x-ref="skeleton"
                class="pointer-events-none absolute inset-0 z-20 rounded-panel bg-surface/90 p-1 opacity-0 transition-opacity duration-200"
                aria-hidden="true"
                hidden
            >
                <x-skeleton type="rooms-table" count="5" />
            </div>
            <div id="rooms-results" x-ref="results" @click="handlePaginationClick($event)">@include('admin.rooms._table')</div>
            <div
                id="rooms-error"
                x-ref="errorBox"
                class="mt-3 rounded-[8px] border border-error/30 bg-error/5 p-4 text-sm text-error"
                role="alert"
                hidden
            >
                <p>Data belum dapat dimuat. Periksa koneksi Anda, lalu coba lagi.</p>
                <button
                    type="button"
                    data-retry
                    @click="refreshTable(lastUrl)"
                    class="mt-2 inline-flex min-h-[44px] items-center rounded-[6px] border border-error/30 px-3 font-medium hover:bg-error/10"
                >
                    Coba lagi
                </button>
            </div>
        </div>

        {{-- Tooltip Melayang Gelap (#112250) di luar overflow-x-auto agar tidak terpotong --}}
        <div
            x-show="tooltip.visible"
            x-cloak
            role="tooltip"
            aria-hidden="true"
            class="pointer-events-none fixed z-[80] -translate-x-1/2 -translate-y-full rounded-[6px] bg-[#112250] px-2.5 py-1.5 text-xs font-medium text-white shadow-[0_8px_24px_rgba(17,34,80,0.2)] whitespace-nowrap"
            :style="`top: ${tooltip.y}px; left: ${tooltip.x}px;`"
            x-text="tooltip.text"
        ></div>

        @include('admin.rooms._form_modal')
        @include('admin.rooms._detail_modal')
    </div>
@endsection
