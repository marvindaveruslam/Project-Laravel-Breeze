<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view (untuk umum/admin).
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request (umum).
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'role' => 'operator', // Default untuk registrasi umum
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));
        Auth::login($user);

        return redirect(route('dashboard.index', absolute: false));
    }

    // ==========================================
    // REGISTRASI KHUSUS GURU
    // ==========================================

    /**
     * Tampilkan halaman registrasi guru.
     */
    public function createGuru(): Response
    {
        return Inertia::render('Auth/RegisterGuru');
    }

    /**
     * Proses registrasi guru.
     * Nama guru harus ada di tabel gurus, lalu akun dihubungkan.
     */
    public function storeGuru(Request $request): RedirectResponse
    {
        $request->validate([
            'nama_guru' => 'required|string|exists:gurus,nama', // Validasi nama harus ada di tabel gurus
            'username'  => 'required|string|unique:users,username',
            'email'     => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password'  => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Cari guru berdasarkan nama
        $guru = Guru::where('nama', $request->nama_guru)->first();

        // Buat akun user baru
        $user = User::create([
            'name'     => $guru->nama,
            'username' => $request->username,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => 'guru', // Default guru pengampu
        ]);

        // Hubungkan akun ke data guru
        $guru->update(['user_id' => $user->id]);

        event(new Registered($user));
        Auth::login($user);

        // Setelah registrasi guru, arahkan ke Data Siswa
        return redirect()->route('dashboard.siswa');
    }
}