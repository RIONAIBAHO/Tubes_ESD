<?php

use App\Models\StokProduk;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/** PRD TE-01: Pemindaian otomatis barang tidak bergerak >= 90 hari. */
Artisan::command('erp:scan-dead-stock', function () {
    $dead = StokProduk::with(['produk', 'cabang'])
        ->whereHas('cabang', fn ($q) => $q->where('is_pusat', false))
        ->where('jumlah_stok', '>', 0)
        ->get()
        ->filter(fn (StokProduk $s) => $s->isDeadStock());

    Log::info('PRD TE-01 Dead Stock Scan', ['jumlah_item' => $dead->count()]);
    $this->info("Ditemukan {$dead->count()} item dead stock (>= ".StokProduk::AMBANG_DEAD_STOCK.' hari).');
})->purpose('Memindai item dead stock >= 90 hari (PRD TE-01)');

Schedule::command('erp:scan-dead-stock')->dailyAt('00:00')->timezone('Asia/Jakarta');
