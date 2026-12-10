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
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\RaporController;
use App\Http\Controllers\WaliKelasController;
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
        // Keuangan / SPP (CRUD)
        Route::get('finance', [PembayaranController::class, 'index'])->name('dashboard.finance');
        Route::post('finance', [PembayaranController::class, 'store'])->name('dashboard.finance.store');
        Route::put('finance/{pembayaran}', [PembayaranController::class, 'update'])->whereNumber('pembayaran')->name('dashboard.finance.update');
        Route::delete('finance/{pembayaran}', [PembayaranController::class, 'destroy'])->whereNumber('pembayaran')->name('dashboard.finance.destroy');
        Route::get('guru', [DashboardController::class, 'guru'])->name('dashboard.guru');
        Route::get('absensi', [DashboardController::class, 'absensi'])->name('dashboard.absensi');
        Route::get('mata-pelajaran', [DashboardController::class, 'mataPelajaran'])->name('dashboard.mata-pelajaran');
        Route::post('mata-pelajaran', [DashboardController::class, 'storeMapel'])->name('dashboard.mata-pelajaran.store');

        // Import Excel Kelas & Guru
        Route::post('classes/import', [KelasController::class, 'import'])->name('classes.import');

        // Import Excel daftar guru / wali kelas / pelajaran
        Route::post('guru/import', [GuruController::class, 'import'])->name('guru.import');

        // Import Excel santri + template + tahun ajaran
        Route::post('santri/import', [SantriController::class, 'import'])->name('santri.import');
        Route::get('santri/template', [SantriController::class, 'template'])->name('santri.template');
        Route::post('tahun-ajaran', [SantriController::class, 'storeTahunAjaran'])->name('tahun-ajaran.store');
    });

    // --- MODUL KELAS (ADMIN, OPERATOR, WALIKELAS) ---
    Route::middleware('role:admin,operator,walikelas')->group(function () {
        Route::get('classes', [DashboardController::class, 'classes'])->name('dashboard.classes');
        Route::get('classes/{kelas}/detail', [KelasController::class, 'show'])->name('dashboard.detail');
        Route::get('classes/{kelas}/presensi-data', [KelasController::class, 'presensiData'])->name('classes.presensi.data');
        Route::post('classes/{kelas}/presensi', [KelasController::class, 'storePresensi'])->name('classes.presensi');
        
        // Hanya Admin yang bisa tambah/edit/hapus jadwal & walikelas
        Route::middleware('role:admin,operator')->group(function () {
            Route::post('classes/{kelas}/guru', [KelasController::class, 'storeGuru'])->name('classes.storeGuru');
            Route::delete('classes/{kelas}/guru/{guruId}', [KelasController::class, 'destroyGuru'])->name('classes.destroyGuru');
            Route::put('classes/{kelas}/walikelas', [KelasController::class, 'updateWalikelas'])->name('classes.updateWalikelas');
            Route::put('classes/{kelas}/guru/{guruId}', [KelasController::class, 'updateGuru'])->name('classes.updateGuru');
        });
    });

    // --- DATA SANTRI & INPUT NILAI (SEMUA PERAN) ---
    // Admin/operator melihat halaman kelola santri; wali kelas/guru melihat santri di kelasnya.
    Route::middleware('role:admin,operator,walikelas,guru')->group(function () {
        Route::get('santri', [SantriController::class, 'halaman'])->name('dashboard.santri');

        // Input nilai per kelas, mata pelajaran, dan cawu
        Route::get('nilai', [NilaiController::class, 'index'])->name('dashboard.nilai');
        Route::put('nilai', [NilaiController::class, 'simpan'])->name('dashboard.nilai.simpan');

        // Guru mengirim nilai ke wali kelas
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
// RUTE CRUD RESOURCE (Tanpa Prefix Dashboard) — HANYA ADMIN & OPERATOR
// ==========================================
Route::middleware(['auth', 'role:admin,operator'])->group(function () {
    Route::resource('kelas', KelasController::class)->parameters(['kelas' => 'kelas']);
    Route::resource('santri', SantriController::class)->except(['show']);
    Route::resource('guru', GuruController::class);
    Route::resource('absensi', AbsensiController::class);
    Route::resource('mata-pelajaran', MataPelajaranController::class);

    // Rute Nested Resource
    Route::resource('kelas/{kelas}/santri', KelasSantriController::class)->names('kelas.santri');
    Route::resource('kelas/{kelas}/guru', KelasGuruController::class)->names('kelas.guru');
});