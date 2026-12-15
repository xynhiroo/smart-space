<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\FilterRuanganRequest;
use App\Services\StatusRuangService;
use Illuminate\View\View;

class RuanganController extends Controller
{
    public function __construct(private readonly StatusRuangService $statusRuang)
    {
    }

    /**
     * Halaman penuh status ketersediaan ruang.
     */
    public function index(FilterRuanganRequest $request): View
    {
        return view('mahasiswa.home', $this->data($request));
    }

    /**
     * Potongan daftar ruang untuk pembaruan otomatis tanpa memuat ulang halaman.
     */
    public function daftar(FilterRuanganRequest $request): View
    {
        return view('mahasiswa.partials.daftar-ruang', $this->data($request));
    }

    /**
     * @return array<string, mixed>
     */
    private function data(FilterRuanganRequest $request): array
    {
        $hasil = $this->statusRuang->daftar(
            now(),
            $request->validated('cari'),
            $request->validated('lokasi'),
            $request->validated('status'),
        );

        // Nama "slot" dipakai Blade untuk komponen, jadi diganti agar tidak bentrok.
        $hasil['slot_terkini'] = $hasil['slot'];
        unset($hasil['slot']);

        return $hasil;
    }
}
