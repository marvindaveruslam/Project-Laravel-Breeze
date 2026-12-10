<?php
// app/Http/Controllers/Auth/AuthenticatedSessionController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    private const ROLE_LABELS = [
        'admin' => 'Administrator',
        'operator' => 'Operator',
        'walikelas' => 'Wali Kelas',
        'guru' => 'Guru Mapel',
    ];

    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->forget('active_role');
        $request->session()->regenerate();

        return redirect()->route('role.select');
    }

    public function role(Request $request): Response
    {
        return Inertia::render('Auth/Role', [
            'roles' => $this->availableRoles($request->user()),
            'activeRole' => $request->session()->get('active_role'),
        ]);
    }

    public function selectRole(Request $request): RedirectResponse
    {
        $roles = $this->availableRoles($request->user());
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys($roles))],
        ]);

        $request->session()->put('active_role', $data['role']);

        return redirect()->route(match ($data['role']) {
            'admin', 'operator' => 'dashboard.index',
            'walikelas' => 'dashboard.walikelas.nilai',
            'guru' => 'dashboard.nilai',
        });
    }

    private function availableRoles(User $user): array
    {
        return array_filter(
            self::ROLE_LABELS,
            fn ($label, $role) => $user->hasRole($role),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * Menghapus sesi autentikasi (logout).
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}