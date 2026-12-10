<?php

namespace App\Services;

use App\Models\DetailPembelian;
use App\Models\KeuanganOperasional;
use App\Models\PembelianStok;
use App\Models\Produk;
use App\Models\StokProduk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StokService
{
    /**
     * Tambah produk master + stok awal (PRD proses 1.0).
     * Bila SKU sudah ada, produk dipakai ulang dan hanya varian ukuran/cabang baru yang ditambahkan.
     */
    public function tambahProduk(array $d): StokProduk
    {
        return DB::transaction(function () use ($d) {
            $produk = Produk::firstOrCreate(
                ['kode_produk' => $d['kode_produk']],
                [
                    'id_kategori' => $d['id_kategori'],
                    'nama_produk' => $d['nama_produk'],
                    'warna' => $d['warna'] ?? null,
                    'harga_beli' => $d['harga_beli'],
                    'harga_jual' => $d['harga_jual'],
                ],
            );

            $stok = StokProduk::where('id_produk', $produk->id_produk)
                ->where('id_cabang', $d['id_cabang'])
                ->where('ukuran', $d['ukuran'])
                ->lockForUpdate()
                ->first();

            if ($stok) {
                $stok->update([
                    'jumlah_stok' => $stok->jumlah_stok + $d['stok_awal'],
                    'tgl_masuk_terakhir' => Carbon::today()->toDateString(),
                ]);

                return $stok;
            }

            return StokProduk::create([
                'id_produk' => $produk->id_produk,
                'id_cabang' => $d['id_cabang'],
                'ukuran' => $d['ukuran'],
                'jumlah_stok' => $d['stok_awal'],
                'tgl_masuk_terakhir' => Carbon::today()->toDateString(),
            ]);
        });
    }

    /**
     * Penerimaan stok (PRD proses 2.0).
     * sumber = supplier: catat pembelian + bukti transfer + pengeluaran kas.
     * sumber = pusat: mutasi stok dari gudang pusat ke cabang tujuan.
     */
    public function terimaStok(User $user, array $d, ?UploadedFile $bukti = null): StokProduk
    {
        return DB::transaction(function () use ($d, $bukti) {
            $tanggal = Carbon::parse($d['tanggal'])->toDateString();
            $stok = StokProduk::where('id_produk', $d['id_produk'])
                ->where('id_cabang', $d['id_cabang'])
                ->where('ukuran', $d['ukuran'])
                ->lockForUpdate()
                ->first()
                ?? StokProduk::create([
                    'id_produk' => $d['id_produk'],
                    'id_cabang' => $d['id_cabang'],
                    'ukuran' => $d['ukuran'],
                    'jumlah_stok' => 0,
                    'tgl_masuk_terakhir' => $tanggal,
                ]);

            if ($d['sumber'] === 'pusat') {
                $pusat = StokProduk::whereHas('cabang', fn ($q) => $q->where('is_pusat', true))
                    ->where('id_produk', $d['id_produk'])
                    ->where('ukuran', $d['ukuran'])
                    ->lockForUpdate()
                    ->first();
                $tersedia = $pusat?->jumlah_stok ?? 0;
                if (! $pusat || $tersedia < $d['jumlah']) {
                    throw ValidationException::withMessages([
                        'jumlah' => "Stok pusat tidak mencukupi untuk ditransfer (tersedia {$tersedia} pcs).",
                    ]);
                }
                $pusat->update(['jumlah_stok' => $tersedia - $d['jumlah']]);
            } else {
                $produk = Produk::findOrFail($d['id_produk']);
                $total = (float) ($d['total_bayar'] ?? 0) ?: $produk->harga_beli * $d['jumlah'];
                $path = $bukti?->store('bukti-transfer', 'public');

                $beli = PembelianStok::create([
                    'id_supplier' => $d['id_supplier'],
                    'id_cabang' => $d['id_cabang'],
                    'tgl_pembelian' => $tanggal,
                    'total_bayar' => $total,
                    'bukti_transfer' => $path,
                ]);
                DetailPembelian::create([
                    'id_pembelian' => $beli->id_pembelian,
                    'id_stok' => $stok->id_stok,
                    'qty' => $d['jumlah'],
                    'harga_satuan' => $total / max($d['jumlah'], 1),
                ]);
                KeuanganOperasional::create([
                    'id_cabang' => $d['id_cabang'],
                    'tgl_catat' => $tanggal,
                    'jenis_arus' => 'Keluar',
                    'kategori_kas' => 'Pembelian_Stok',
                    'nominal' => $total,
                    'keterangan' => 'Pembelian stok '.$produk->nama_produk.' dari supplier',
                    // Pengeluaran baru final setelah bukti transfer diverifikasi Owner (PRD 5.3.3).
                    'status' => $path ? 'Tercatat' : 'Menunggu',
                ]);
            }

            $stok->update([
                'jumlah_stok' => $stok->jumlah_stok + $d['jumlah'],
                'tgl_masuk_terakhir' => $tanggal,
            ]);

            return $stok;
        });
    }
}
