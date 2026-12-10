<?php

use App\Http\Controllers\AnalisisController;
use App\Http\Controllers\AuditWebController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CrmWebController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HrmWebController;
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
    Route::post('/penjualan/{transaksi}/retur-void', [PenjualanController::class, 'ajukanReturVoid'])->name('penjualan.retur');

    Route::get('/peringatan-stok', [PeringatanController::class, 'index'])->name('peringatan.index');

    // Modul CRM (PRD 4.6 & 5.5)
    Route::get('/pelanggan', [CrmWebController::class, 'index'])->name('crm.index');
    Route::post('/pelanggan', [CrmWebController::class, 'store'])->name('crm.store');
    Route::post('/pelanggan/{pelanggan}/broadcast', [CrmWebController::class, 'broadcast'])->name('crm.broadcast');
    Route::get('/pelanggan/ekspor', [CrmWebController::class, 'export'])->middleware('role:Owner')->name('crm.export');

    // Modul HRM (PRD 4.8 & 5.7)
    Route::get('/sdm', [HrmWebController::class, 'index'])->name('hrm.index');
    Route::post('/sdm/check-in', [HrmWebController::class, 'checkIn'])->name('hrm.checkin');
    Route::post('/sdm/check-out', [HrmWebController::class, 'checkOut'])->name('hrm.checkout');
    Route::post('/sdm/cuti-lembur', [HrmWebController::class, 'ajukanCutiLembur'])->name('hrm.cuti.store');
    Route::patch('/sdm/cuti-lembur/{pengajuan}/proses', [HrmWebController::class, 'prosesCutiLembur'])->middleware('role:Owner,Supervisor_Cabang')->name('hrm.cuti.proses');
    Route::post('/sdm/payroll/hitung', [HrmWebController::class, 'hitungPayroll'])->middleware('role:Owner')->name('hrm.payroll.hitung');
    Route::patch('/sdm/payroll/{payroll}/setujui', [HrmWebController::class, 'setujuiPayroll'])->middleware('role:Owner')->name('hrm.payroll.setujui');

    // Pusat Persetujuan, Opname, Mutasi & Audit Trail (PRD Bab V)
    Route::middleware('role:Owner,Supervisor_Cabang')->group(function () {
        Route::get('/audit-persetujuan', [AuditWebController::class, 'index'])->name('audit.index');
        Route::post('/audit-persetujuan/opname', [AuditWebController::class, 'ajukanOpname'])->name('audit.opname.store');
        Route::post('/audit-persetujuan/mutasi', [AuditWebController::class, 'buatMutasi'])->name('audit.mutasi.store');
        Route::patch('/audit-persetujuan/retur-void/{retur}', [AuditWebController::class, 'prosesReturVoid'])->name('audit.retur.proses');
    });
    Route::patch('/audit-persetujuan/mutasi/{mutasi}/terima', [AuditWebController::class, 'terimaMutasi'])->name('audit.mutasi.terima');

    // Admin Cabang boleh input biaya operasional harian (PRD 5.1 Tabel 25)
    Route::post('/keuangan', [KeuanganController::class, 'store'])->middleware('role:Owner,Admin_Cabang')->name('keuangan.store');

    // Khusus Owner (Ibu Wulan)
    Route::middleware('role:Owner')->group(function () {
        Route::patch('/audit-persetujuan/opname/{opname}', [AuditWebController::class, 'prosesOpname'])->name('audit.opname.proses');
        Route::patch('/audit-persetujuan/pembelian/{pembelian}', [AuditWebController::class, 'prosesPembelian'])->name('audit.pembelian.proses');
        Route::post('/stok', [StokController::class, 'store'])->name('stok.store');
        Route::put('/stok/{produk}', [StokController::class, 'update'])->name('stok.update');
        Route::delete('/stok/{produk}', [StokController::class, 'destroy'])->name('stok.destroy');

        Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan.index');
        Route::patch('/keuangan/{keuangan}/setujui', [KeuanganController::class, 'setujui'])->name('keuangan.setujui');

        Route::get('/analisis-terlaris', [AnalisisController::class, 'index'])->name('analisis.index');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/unduh', [LaporanController::class, 'unduh'])->name('laporan.unduh');
        Route::get('/laporan/riwayat/{laporan}', [LaporanController::class, 'unduhRiwayat'])->name('laporan.riwayat');
    });
});
