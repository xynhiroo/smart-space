@extends('layouts.admin', ['title' => 'Tambah Jadwal'])

@section('content')
    <div class="max-w-2xl">
        <div class="mb-6">
            <nav class="flex items-center gap-2 text-xs text-ink/60 mb-2">
                <a href="{{ route('admin.schedules.index') }}" class="hover:text-primary">Kelola Jadwal</a>
                <span>/</span>
                <span class="text-ink font-medium">Tambah</span>
            </nav>
            <h1 class="text-2xl font-bold font-display text-ink tracking-tight">Tambah Jadwal</h1>
            <p class="text-sm text-ink/70 mt-1">Daftarkan jadwal perkuliahan baru pada sebuah ruangan.</p>
        </div>

        <div class="rounded-panel border border-line bg-surface p-6 shadow-xs">
            <form method="POST" action="{{ route('admin.schedules.store') }}">
                @csrf
                @include('admin.schedules._form', ['schedule' => null, 'submitLabel' => 'Simpan'])
            </form>
        </div>
    </div>
@endsection
