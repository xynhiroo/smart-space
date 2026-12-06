<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class RuanganController extends Controller
{
    public function index(): View
    {
        return view('mahasiswa.home');
    }
}
