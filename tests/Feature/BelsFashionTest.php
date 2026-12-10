<?php

use App\Models\StokProduk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

it('mengarahkan tamu ke halaman login', function () {
    $this->get('/')->assertRedirect('/login');
    $this->get('/login')->assertOk();
});

it('owner dapat membuka seluruh halaman utama', function () {
    $owner = User::where('username', 'owner')->first();

    foreach (['/', '/stok', '/penjualan', '/keuangan', '/peringatan-stok', '/analisis-terlaris', '/laporan'] as $url) {
        $this->actingAs($owner)->get($url)->assertOk();
    }
});

it('admin cabang tidak boleh membuka keuangan dan laporan', function () {
    $kasir = User::where('username', 'kasir.medankota')->first();

    $this->actingAs($kasir)->get('/')->assertOk();
    $this->actingAs($kasir)->get('/keuangan')->assertForbidden();
    $this->actingAs($kasir)->get('/laporan')->assertForbidden();
});

it('mencatat penjualan dan memotong stok cabang', function () {
    $kasir = User::where('username', 'kasir.medankota')->first();
    $stok = StokProduk::where('id_cabang', $kasir->id_cabang)->where('jumlah_stok', '>=', 5)->first();
    $sebelum = $stok->jumlah_stok;

    $this->actingAs($kasir)->post('/penjualan', [
        'id_produk' => $stok->id_produk,
        'ukuran' => $stok->ukuran,
        'jumlah' => 2,
        'id_cabang' => $stok->id_cabang,
        'kanal_penjualan' => 'Offline',
    ])->assertSessionHasNoErrors();

    expect($stok->fresh()->jumlah_stok)->toBe($sebelum - 2);
    expect($stok->fresh()->tgl_terjual_terakhir->isToday())->toBeTrue();
});

it('menolak penjualan yang melebihi stok', function () {
    $kasir = User::where('username', 'kasir.medankota')->first();
    $stok = StokProduk::where('id_cabang', $kasir->id_cabang)->where('jumlah_stok', '>', 0)->first();

    $this->actingAs($kasir)->post('/penjualan', [
        'id_produk' => $stok->id_produk,
        'ukuran' => $stok->ukuran,
        'jumlah' => $stok->jumlah_stok + 1,
        'id_cabang' => $stok->id_cabang,
        'kanal_penjualan' => 'Offline',
    ])->assertSessionHasErrors('jumlah');

    expect($stok->fresh()->jumlah_stok)->toBe($stok->jumlah_stok);
});
