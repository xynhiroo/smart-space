<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GantiKataSandiRequest;
use App\Http\Requests\Admin\PerbaruiProfilRequest;
use App\Services\AkunAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private readonly AkunAdminService $akun)
    {
    }

    public function index(Request $request): View
    {
        return view('admin.accounts.index', ['admin' => $request->user('admin')]);
    }

    public function perbaruiProfil(PerbaruiProfilRequest $request): RedirectResponse
    {
        $this->akun->perbaruiProfil(
            $request->user('admin'),
            $request->validated('nama'),
            $request->validated('email'),
            $request->validated('current_password'),
        );

        return redirect()
            ->route('admin.accounts.index')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    public function gantiKataSandi(GantiKataSandiRequest $request): RedirectResponse
    {
        $this->akun->gantiKataSandi(
            $request->user('admin'),
            $request->validated('current_password'),
            $request->validated('password'),
        );

        return redirect()
            ->route('admin.accounts.index')
            ->with('status', 'Kata sandi berhasil diganti. Sesi di perangkat lain telah berakhir.');
    }
}
