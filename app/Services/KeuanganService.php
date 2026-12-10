<?php

namespace App\Services;

use App\Models\KeuanganOperasional;
use App\Models\TransaksiPenjualan;

class KeuanganService
{
    /**
     * PRD proses 3.0: setiap penjualan lunas dicatat sebagai pemasukan.
     * Dikelompokkan per cabang per hari ("Penjualan harian · Medan Kota") seperti pada desain.
     */
    public static function catatPemasukanPenjualan(TransaksiPenjualan $trx): void
    {
        $tanggal = $trx->tgl_transaksi->toDateString();
        $baris = KeuanganOperasional::query()
            ->where('jenis_arus', 'Masuk')
            ->where('kategori_kas', 'Penjualan')
            ->where('id_cabang', $trx->id_cabang)
            ->where('tgl_catat', $tanggal)
            ->lockForUpdate()
            ->first();

        if ($baris) {
            $baris->update(['nominal' => $baris->nominal + $trx->total_omset]);

            return;
        }

        KeuanganOperasional::create([
            'id_cabang' => $trx->id_cabang,
            'tgl_catat' => $tanggal,
            'jenis_arus' => 'Masuk',
            'kategori_kas' => 'Penjualan',
            'nominal' => $trx->total_omset,
            'keterangan' => 'Penjualan harian · '.$trx->cabang->nama_cabang,
            'status' => 'Tercatat',
        ]);
    }
}
