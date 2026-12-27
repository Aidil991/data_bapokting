<?php

use App\Http\Controllers\NotifController;
use App\Http\Controllers\ApiHargaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController; 
use App\Http\Controllers\PasswordController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfilController;

Route::redirect('/', '/login');

// Hanya untuk tamu (belum login)
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/forgot-password', [PasswordController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'sendLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->name('password.update');
});

// Hanya untuk yang sudah login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::get('/kontak', [ProfilController::class, 'show'])->name('kontak');
    Route::put('/kontak', [ProfilController::class, 'update'])->name('profil.update');
    Route::post('/kontak/foto', [ProfilController::class, 'foto'])->name('profil.foto');

    Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
    
    Route::get('/semua-pengamatan', [BarangController::class, 'semuaPengamatan'])->name('pengamatan.semua');

    Route::get('/notifikasi', [NotifController::class, 'index'])->name('notif.index');
    Route::post('/notifikasi/baca', [NotifController::class, 'baca'])->name('notif.baca');

    Route::middleware('role:user')
        ->get('/user/dashboard', fn () => view('user.dashboard'))
        ->name('user.dashboard');

    Route::middleware('role:pedagang')
        ->get('/pedagang/dashboard', fn () => view('pedagang.dashboard'))
        ->name('pedagang.dashboard');

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', fn () => view('admin.dashboard'))->name('admin.dashboard');
        Route::get('/data', fn () => view('admin.data'))->name('admin.data');
        Route::post('/impor', [BarangController::class, 'impor'])->name('admin.impor');

        
        Route::post('/barang', [BarangController::class, 'store'])->name('admin.barang.store');
        Route::put('/barang/{barang}', [BarangController::class, 'update'])->name('admin.barang.update');
        Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->name('admin.barang.destroy');
        Route::delete('/barang', [BarangController::class, 'destroyAll'])->name('admin.barang.destroyAll');
        Route::post('/pengamatan', [BarangController::class, 'storePengamatan'])->name('admin.pengamatan.store');
        Route::put('/pengamatan/{pengamatan}', [BarangController::class, 'updatePengamatan'])->name('admin.pengamatan.update');
        Route::delete('/pengamatan/{pengamatan}', [BarangController::class, 'destroyPengamatan'])->name('admin.pengamatan.destroy');
    });
});

Route::middleware(['api.token', 'throttle:60,1'])->prefix('api/v1')->group(function () {
    Route::get('/komoditas', [ApiHargaController::class, 'komoditas']);
    Route::get('/harga', [ApiHargaController::class, 'harga']);
    Route::get('/harga/ringkasan', [ApiHargaController::class, 'ringkasan']);
});