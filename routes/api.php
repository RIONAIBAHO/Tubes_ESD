<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CrmController;
use App\Http\Controllers\Api\HrmController;
use App\Http\Controllers\Api\SalesController;
use App\Http\Controllers\Api\ScmController;
use Illuminate\Support\Facades\Route;

// PRD 5.4.2: Maksimal 5 percobaan login per menit pada /api/auth/login
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/auth/refresh', [AuthController::class, 'refresh'])->middleware('throttle:10,1');

// PRD 5.4.1 & 5.4.2: JWT Auth + maksimal 60 permintaan per menit untuk operasional standar
Route::middleware(['jwt', 'throttle:60,1'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // ------------------------------------------------------------------ Modul CRM (PRD 4.6 & 5.5)
    Route::get('/crm/pelanggan', [CrmController::class, 'index']);
    Route::post('/crm/pelanggan', [CrmController::class, 'store']);
    Route::post('/crm/pelanggan/{pelanggan}/broadcast', [CrmController::class, 'broadcast']);
    Route::get('/crm/kpi', [CrmController::class, 'kpi']);
    Route::get('/crm/pelanggan/export', [CrmController::class, 'export'])->middleware('role:Owner');

    // ------------------------------------------------------------------ Modul SCM (PRD 4.7, 5.3.3 & 5.6)
    Route::get('/scm/dead-stock', [ScmController::class, 'deadStock']);
    Route::post('/scm/mutasi', [ScmController::class, 'buatMutasi']);
    Route::patch('/scm/mutasi/{mutasi}/terima', [ScmController::class, 'terimaMutasi']);
    Route::post('/scm/opname', [ScmController::class, 'ajukanOpname'])->middleware('role:Owner,Supervisor_Cabang');
    Route::patch('/scm/opname/{opname}/proses', [ScmController::class, 'prosesOpname'])->middleware('role:Owner');
    Route::patch('/scm/pembelian/{pembelian}/proses', [ScmController::class, 'prosesPembelian'])->middleware('role:Owner');

    // ------------------------------------------------------------------ Modul HRM (PRD 4.8, 5.3.4 & 5.7)
    Route::get('/hrm/presensi', [HrmController::class, 'presensiIndex']);
    Route::post('/hrm/presensi/check-in', [HrmController::class, 'checkIn']);
    Route::post('/hrm/presensi/check-out', [HrmController::class, 'checkOut']);
    Route::post('/hrm/cuti-lembur', [HrmController::class, 'ajukanCutiLembur']);
    Route::patch('/hrm/cuti-lembur/{pengajuan}/proses', [HrmController::class, 'prosesCutiLembur'])->middleware('role:Owner,Supervisor_Cabang');
    Route::post('/hrm/payroll/hitung', [HrmController::class, 'hitungPayroll'])->middleware('role:Owner');
    Route::patch('/hrm/payroll/{payroll}/setujui', [HrmController::class, 'setujuiPayroll'])->middleware('role:Owner');
    Route::get('/hrm/karyawan/{karyawan}', [HrmController::class, 'profilKaryawan']);

    // ------------------------------------------------------------------ Modul Marketing & Sales (PRD 4.9, 5.3.1, 5.3.2 & 5.8)
    Route::post('/sales/transaksi', [SalesController::class, 'store']);
    Route::post('/sales/transaksi/{transaksi}/retur-void', [SalesController::class, 'ajukanReturVoid']);
    Route::patch('/sales/retur-void/{retur}/proses', [SalesController::class, 'prosesReturVoid'])->middleware('role:Owner,Supervisor_Cabang');
    Route::get('/sales/promo', [SalesController::class, 'promoIndex']);
    Route::post('/sales/promo', [SalesController::class, 'promoStore'])->middleware('role:Owner');
});
