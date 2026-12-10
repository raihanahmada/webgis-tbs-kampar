<?php

use App\Http\Controllers\Admin\DaftarSupirController;
use App\Http\Controllers\Admin\KirimController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\RekapController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SupirController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect(auth()->check() ? auth()->user()->beranda() : '/login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'peran:admin_ram'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/kirim', [KirimController::class, 'create'])->name('kirim');
    Route::post('/kirim', [KirimController::class, 'store'])->name('kirim.store');
    Route::get('/kirim/{pengiriman}', [KirimController::class, 'terkirim'])->name('kirim.terkirim');
    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring');
    Route::get('/rekap', [RekapController::class, 'index'])->name('rekap');
    Route::get('/rekap/ekspor', [RekapController::class, 'ekspor'])->name('rekap.ekspor');
    Route::get('/supir', [DaftarSupirController::class, 'index'])->name('supir');
    Route::post('/supir', [DaftarSupirController::class, 'store'])->name('supir.store');
});

Route::middleware(['auth', 'peran:supir'])->prefix('supir')->name('supir.')->group(function () {
    Route::get('/', [SupirController::class, 'index'])->name('index');
    Route::get('/cek', [SupirController::class, 'cek'])->name('cek');
    Route::post('/push', [SupirController::class, 'langganan'])->name('push');
    Route::get('/tugas/{pengiriman}', [SupirController::class, 'show'])->name('show');
    Route::post('/tugas/{pengiriman}/berangkat', [SupirController::class, 'berangkat'])->name('berangkat');
    Route::post('/tugas/{pengiriman}/tiba', [SupirController::class, 'tiba'])->name('tiba');
    Route::post('/tugas/{pengiriman}/bongkar', [SupirController::class, 'bongkar'])->name('bongkar');
});
