<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\KelasSantriController;
use App\Http\Controllers\KelasGuruController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\MataPelajaranController;
use App\Http\Controllers\NilaiController;
use App\Http\Controllers\RaporController;
use App\Http\Controllers\WaliKelasController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// ==========================================
// RUTE AUTENTIKASI (MULTI-PORTAL)
// ==========================================
Route::get('login/{portal?}', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('login/{portal?}', [AuthenticatedSessionController::class, 'store']);

require __DIR__.'/auth.php';

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ==========================================
// RUTE DASHBOARD (PREFIX: /dashboard)
// ==========================================
Route::middleware('auth')->prefix('dashboard')->group(function () {

    // --- HANYA ADMIN & OPERATOR ---
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard.index');
        Route::get('finance', [DashboardController::class, 'finance'])->name('dashboard.finance');
        Route::get('guru', [DashboardController::class, 'guru'])->name('dashboard.guru');
        Route::get('absensi', [DashboardController::class, 'absensi'])->name('dashboard.absensi');
        Route::get('mata-pelajaran', [DashboardController::class, 'mataPelajaran'])->name('dashboard.mata-pelajaran');

        // Import Excel Kelas & Guru
        Route::post('classes/import', [KelasController::class, 'import'])->name('classes.import');
        Route::post('guru/import', [GuruController::class, 'import'])->name('guru.import');
        Route::post('santri/import', [SantriController::class, 'import'])->name('santri.import');
        Route::get('santri/template', [SantriController::class, 'template'])->name('santri.template');
        Route::post('tahun-ajaran', [SantriController::class, 'storeTahunAjaran'])->name('tahun-ajaran.store');
    });

    // --- MODUL KELAS (ADMIN, OPERATOR, WALIKELAS) ---
    Route::middleware('role:admin,operator,walikelas')->group(function () {
        Route::get('classes', [DashboardController::class, 'classes'])->name('dashboard.classes');
        Route::get('classes/{kelas}/detail', [KelasController::class, 'show'])->name('dashboard.detail');

        Route::middleware('role:admin,operator')->group(function () {
            Route::post('classes/{kelas}/guru', [KelasController::class, 'storeGuru'])->name('classes.storeGuru');
            Route::delete('classes/{kelas}/guru/{guruId}', [KelasController::class, 'destroyGuru'])->name('classes.destroyGuru');
            Route::put('classes/{kelas}/walikelas', [KelasController::class, 'updateWalikelas'])->name('classes.updateWalikelas');
            Route::put('classes/{kelas}/guru/{guruId}', [KelasController::class, 'updateGuru'])->name('classes.updateGuru');
        });
    });

    // --- DATA SANTRI & INPUT NILAI (SEMUA PERAN) ---
    Route::middleware('role:admin,operator,walikelas,guru')->group(function () {
        Route::get('santri', [SantriController::class, 'halaman'])->name('dashboard.santri');
        Route::get('nilai', [NilaiController::class, 'index'])->name('dashboard.nilai');
        Route::put('nilai', [NilaiController::class, 'simpan'])->name('dashboard.nilai.simpan');
        Route::get('nilai/kirim', [NilaiController::class, 'kirimIndex'])->name('dashboard.nilai.kirim');
        Route::post('nilai/kirim', [NilaiController::class, 'kirim'])->name('dashboard.nilai.kirim.store');
    });

    // --- DETAIL SANTRI, HALAMAN WALI KELAS, RAPOR (ADMIN, OPERATOR, WALI KELAS) ---
    Route::middleware('role:admin,operator,walikelas')->group(function () {
        Route::get('santri/{santri}', [SantriController::class, 'show'])->whereNumber('santri')->name('dashboard.santri.show');
        Route::put('santri/{santri}/biodata', [SantriController::class, 'updateBiodata'])->whereNumber('santri')->name('dashboard.santri.biodata');
        Route::post('santri/{santri}/kehadiran', [SantriController::class, 'storeKehadiran'])->whereNumber('santri')->name('dashboard.santri.kehadiran.store');
        Route::delete('santri/{santri}/kehadiran/{kehadiran}', [SantriController::class, 'destroyKehadiran'])->whereNumber(['santri', 'kehadiran'])->name('dashboard.santri.kehadiran.destroy');

        Route::get('walikelas/nilai', [WaliKelasController::class, 'index'])->name('dashboard.walikelas.nilai');
        Route::get('rapor/{santri}', [RaporController::class, 'banat'])->whereNumber('santri')->name('dashboard.rapor.banat');
    });
});

// ==========================================
// RUTE CRUD MANUAL (Tanpa Prefix Dashboard) — HANYA ADMIN & OPERATOR
// ==========================================
Route::middleware(['auth', 'role:admin,operator'])->group(function () {
    // --- KELAS ---
    Route::get('kelas', [KelasController::class, 'index'])->name('kelas.index');
    Route::get('kelas/create', [KelasController::class, 'create'])->name('kelas.create');
    Route::post('kelas', [KelasController::class, 'store'])->name('kelas.store');
    Route::get('kelas/{kelas}', [KelasController::class, 'show'])->name('kelas.show');
    Route::get('kelas/{kelas}/edit', [KelasController::class, 'edit'])->name('kelas.edit');
    Route::put('kelas/{kelas}', [KelasController::class, 'update'])->name('kelas.update');
    Route::delete('kelas/{kelas}', [KelasController::class, 'destroy'])->name('kelas.destroy');

    // --- SANTRI ---
    Route::get('santri', [SantriController::class, 'index'])->name('santri.index');
    Route::get('santri/create', [SantriController::class, 'create'])->name('santri.create');
    Route::post('santri', [SantriController::class, 'store'])->name('santri.store');
    Route::get('santri/{santri}/edit', [SantriController::class, 'edit'])->name('santri.edit');
    Route::put('santri/{santri}', [SantriController::class, 'update'])->name('santri.update');
    Route::delete('santri/{santri}', [SantriController::class, 'destroy'])->name('santri.destroy');

    // --- GURU ---
    Route::get('guru', [GuruController::class, 'index'])->name('guru.index');
    Route::get('guru/create', [GuruController::class, 'create'])->name('guru.create');
    Route::post('guru', [GuruController::class, 'store'])->name('guru.store');
    Route::get('guru/{guru}', [GuruController::class, 'show'])->name('guru.show');
    Route::get('guru/{guru}/edit', [GuruController::class, 'edit'])->name('guru.edit');
    Route::put('guru/{guru}', [GuruController::class, 'update'])->name('guru.update');
    Route::delete('guru/{guru}', [GuruController::class, 'destroy'])->name('guru.destroy');

    // --- ABSENSI ---
    Route::get('absensi', [AbsensiController::class, 'index'])->name('absensi.index');
    Route::get('absensi/create', [AbsensiController::class, 'create'])->name('absensi.create');
    Route::post('absensi', [AbsensiController::class, 'store'])->name('absensi.store');
    Route::get('absensi/{absensi}', [AbsensiController::class, 'show'])->name('absensi.show');
    Route::get('absensi/{absensi}/edit', [AbsensiController::class, 'edit'])->name('absensi.edit');
    Route::put('absensi/{absensi}', [AbsensiController::class, 'update'])->name('absensi.update');
    Route::delete('absensi/{absensi}', [AbsensiController::class, 'destroy'])->name('absensi.destroy');

    // --- MATA PELAJARAN ---
    Route::get('mata-pelajaran', [MataPelajaranController::class, 'index'])->name('mata-pelajaran.index');
    Route::get('mata-pelajaran/create', [MataPelajaranController::class, 'create'])->name('mata-pelajaran.create');
    Route::post('mata-pelajaran', [MataPelajaranController::class, 'store'])->name('mata-pelajaran.store');
    Route::get('mata-pelajaran/{mataPelajaran}', [MataPelajaranController::class, 'show'])->name('mata-pelajaran.show');
    Route::get('mata-pelajaran/{mataPelajaran}/edit', [MataPelajaranController::class, 'edit'])->name('mata-pelajaran.edit');
    Route::put('mata-pelajaran/{mataPelajaran}', [MataPelajaranController::class, 'update'])->name('mata-pelajaran.update');
    Route::delete('mata-pelajaran/{mataPelajaran}', [MataPelajaranController::class, 'destroy'])->name('mata-pelajaran.destroy');

    // --- KELAS SANTRI (Nested) ---
    Route::get('kelas/{kelas}/santri', [KelasSantriController::class, 'index'])->name('kelas.santri.index');
    Route::get('kelas/{kelas}/santri/create', [KelasSantriController::class, 'create'])->name('kelas.santri.create');
    Route::post('kelas/{kelas}/santri', [KelasSantriController::class, 'store'])->name('kelas.santri.store');
    Route::get('kelas/{kelas}/santri/{santri}', [KelasSantriController::class, 'show'])->name('kelas.santri.show');
    Route::get('kelas/{kelas}/santri/{santri}/edit', [KelasSantriController::class, 'edit'])->name('kelas.santri.edit');
    Route::put('kelas/{kelas}/santri/{santri}', [KelasSantriController::class, 'update'])->name('kelas.santri.update');
    Route::delete('kelas/{kelas}/santri/{santri}', [KelasSantriController::class, 'destroy'])->name('kelas.santri.destroy');

    // --- KELAS GURU (Nested) ---
    Route::get('kelas/{kelas}/guru', [KelasGuruController::class, 'index'])->name('kelas.guru.index');
    Route::get('kelas/{kelas}/guru/create', [KelasGuruController::class, 'create'])->name('kelas.guru.create');
    Route::post('kelas/{kelas}/guru', [KelasGuruController::class, 'store'])->name('kelas.guru.store');
    Route::get('kelas/{kelas}/guru/{guru}', [KelasGuruController::class, 'show'])->name('kelas.guru.show');
    Route::get('kelas/{kelas}/guru/{guru}/edit', [KelasGuruController::class, 'edit'])->name('kelas.guru.edit');
    Route::put('kelas/{kelas}/guru/{guru}', [KelasGuruController::class, 'update'])->name('kelas.guru.update');
    Route::delete('kelas/{kelas}/guru/{guru}', [KelasGuruController::class, 'destroy'])->name('kelas.guru.destroy');
});