<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SIAKAD Web Routes
|--------------------------------------------------------------------------
|
| Struktur middleware:
|   web          → session, CSRF, cookie encryption (bawaan Laravel)
|   auth         → cek login (redirect ke /login jika belum)
|   active       → cek is_active setiap request (EnsureAccountActive)
|   timeout      → session timeout 2 jam (SessionTimeout)
|   role:X       → cek role (RoleMiddleware)
|
*/

// ── Public Routes ──────────────────────────────────────────────────────────
Route::middleware('web')->group(function () {

    Route::get('/', fn() => redirect()->route('login'));

    // Auth: login / logout
    Route::get( '/login',  [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login',  [LoginController::class, 'login']);
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Auth: forgot & reset password
    Route::get( '/forgot-password',         [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password',         [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get( '/reset-password/{token}',  [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password',          [ForgotPasswordController::class, 'reset'])->name('password.update');
});

// ── Protected Routes (semua butuh login + active check + timeout) ──────────
Route::middleware(['web', 'auth', 'active', 'timeout'])->group(function () {

    // ── Admin & Superadmin ─────────────────────────────────────────────────
    Route::prefix('admin')->name('admin.')->middleware('role:admin,superadmin')->group(function () {
        Route::get('/dashboard', fn() => view('admin.dashboard'))->name('dashboard');
        Route::get('/mahasiswa', fn() => view('admin.mahasiswa.index'))->name('mahasiswa.index');
        Route::get('/dosen',     fn() => view('admin.dosen.index'))->name('dosen.index');
        // ... tambahkan route admin lainnya
    });

    // ── Dosen ──────────────────────────────────────────────────────────────
    Route::prefix('dosen')->name('dosen.')->middleware('role:dosen')->group(function () {
        Route::get('/dashboard',  fn() => view('dosen.dashboard'))->name('dashboard');
        Route::get('/penilaian',  fn() => view('dosen.penilaian.index'))->name('penilaian.index');
        Route::get('/jadwal',     fn() => view('dosen.jadwal.index'))->name('jadwal.index');
        // ... tambahkan route dosen lainnya
    });

    // ── Mahasiswa ──────────────────────────────────────────────────────────
    Route::prefix('mahasiswa')->name('mahasiswa.')->middleware('role:mahasiswa')->group(function () {
        Route::get('/dashboard',  fn() => view('mahasiswa.dashboard'))->name('dashboard');
        Route::get('/krs',        fn() => view('mahasiswa.krs.index'))->name('krs.index');
        Route::get('/khs',        fn() => view('mahasiswa.khs.index'))->name('khs.index');
        Route::get('/transkrip',  fn() => view('mahasiswa.transkrip'))->name('transkrip');
        Route::get('/jadwal',     fn() => view('mahasiswa.jadwal'))->name('jadwal');
        // ... tambahkan route mahasiswa lainnya
    });
});
// routes/web.php — tambah di paling bawah
require __DIR__.'/rbac.php';