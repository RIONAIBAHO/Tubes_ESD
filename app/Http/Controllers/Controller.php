<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Cabang aktif untuk filter. Admin Cabang selalu terkunci ke cabangnya sendiri;
     * Owner boleh memilih cabang tertentu atau semua (null).
     */
    protected function idCabangFilter(Request $request): ?int
    {
        $user = $request->user();
        if (! $user->isOwner()) {
            return $user->id_cabang;
        }
        $id = (int) $request->query('cabang');

        return $id > 0 && Cabang::toko()->whereKey($id)->exists() ? $id : null;
    }

    /** Cabang toko yang boleh dilihat pengguna. */
    protected function cabangToko(Request $request)
    {
        $user = $request->user();

        return Cabang::toko()
            ->when(! $user->isOwner(), fn ($q) => $q->where('id_cabang', $user->id_cabang))
            ->orderBy('id_cabang')
            ->get();
    }

    protected function sukses(string $pesan)
    {
        return back()->with('sukses', $pesan);
    }

    protected function atribut(): array
    {
        return [
            'nama_produk' => 'Nama produk', 'kode_produk' => 'SKU', 'id_kategori' => 'Kategori', 'kategori_baru' => 'Nama kategori baru',
            'ukuran' => 'Ukuran', 'warna' => 'Warna', 'id_cabang' => 'Cabang', 'harga_beli' => 'Harga beli', 'harga_jual' => 'Harga jual',
            'stok_awal' => 'Stok awal', 'batas_minimum' => 'Batas minimum', 'id_produk' => 'Produk', 'jumlah' => 'Jumlah',
            'tanggal' => 'Tanggal', 'sumber' => 'Sumber stok', 'id_supplier' => 'Supplier', 'total_bayar' => 'Total bayar',
            'bukti_transfer' => 'Bukti transfer', 'kanal_penjualan' => 'Kanal penjualan', 'jenis_arus' => 'Jenis', 'kategori_kas' => 'Kategori',
            'sub_kategori' => 'Pos operasional', 'nominal' => 'Jumlah', 'keterangan' => 'Keterangan', 'jenis' => 'Jenis laporan',
            'periode' => 'Periode', 'format' => 'Format',
        ];
    }
}
