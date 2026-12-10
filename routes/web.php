<?php

use App\Http\Controllers\AnalisisController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\PeringatanController;
use App\Http\Controllers\StokController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'masuk'])->middleware('throttle:5,1')->name('login.proses');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'keluar'])->name('logout');

    // Owner & Admin/Kasir Cabang (Admin otomatis dibatasi ke cabangnya)
    Route::get('/', [DashboardController::class, 'index'])->name('beranda');

    Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
    Route::post('/stok/penerimaan', [StokController::class, 'terima'])->name('stok.terima');

    Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
    Route::post('/penjualan', [PenjualanController::class, 'store'])->name('penjualan.store');
    Route::patch('/penjualan/{transaksi}/lunas', [PenjualanController::class, 'lunas'])->name('penjualan.lunas');

    Route::get('/peringatan-stok', [PeringatanController::class, 'index'])->name('peringatan.index');

    // Khusus Owner (Ibu Wulan)
    Route::middleware('role:Owner')->group(function () {
        Route::post('/stok', [StokController::class, 'store'])->name('stok.store');
        Route::put('/stok/{produk}', [StokController::class, 'update'])->name('stok.update');
        Route::delete('/stok/{produk}', [StokController::class, 'destroy'])->name('stok.destroy');

        Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan.index');
        Route::post('/keuangan', [KeuanganController::class, 'store'])->name('keuangan.store');
        Route::patch('/keuangan/{keuangan}/setujui', [KeuanganController::class, 'setujui'])->name('keuangan.setujui');

        Route::get('/analisis-terlaris', [AnalisisController::class, 'index'])->name('analisis.index');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/unduh', [LaporanController::class, 'unduh'])->name('laporan.unduh');
        Route::get('/laporan/riwayat/{laporan}', [LaporanController::class, 'unduhRiwayat'])->name('laporan.riwayat');
    });
});
