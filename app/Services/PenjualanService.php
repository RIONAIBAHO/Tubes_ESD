<?php

namespace App\Services;

use App\Models\DetailPenjualan;
use App\Models\StokProduk;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenjualanService
{
    /**
     * PRD proses 3.0 + 5.2.1 (Real-Time Stock Guard):
     * cek stok >= qty -> simpan transaksi -> kurangi stok -> update tgl_terjual_terakhir -> catat pemasukan.
     * Seluruhnya dalam satu DB transaction dengan penguncian baris agar tidak terjadi stok minus.
     *
     * @param  array{id_produk:int, ukuran:string, jumlah:int, id_cabang:int, kanal_penjualan:string}  $data
     */
    public function catat(User $user, array $data): TransaksiPenjualan
    {
        return DB::transaction(function () use ($user, $data) {
            $stok = StokProduk::with('produk', 'cabang')
                ->where('id_produk', $data['id_produk'])
                ->where('id_cabang', $data['id_cabang'])
                ->where('ukuran', $data['ukuran'])
                ->lockForUpdate()
                ->first();

            $tersisa = $stok?->jumlah_stok ?? 0;
            if (! $stok || $tersisa < $data['jumlah']) {
                $nama = $stok?->produk->nama_produk ?? 'produk';
                $cabang = $stok?->cabang->nama_cabang ?? 'cabang terpilih';
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$nama} ukuran {$data['ukuran']} pada {$cabang} tidak mencukupi (tersisa {$tersisa} pcs).",
                ]);
            }

            // Harga ditarik dari master produk (Price Lock, PRD 5.8) — kasir tidak dapat mengubahnya.
            $harga = $stok->produk->harga_jual;
            $subtotal = $harga * $data['jumlah'];
            $sekarang = Carbon::now();
            $online = $data['kanal_penjualan'] !== 'Offline';

            $trx = TransaksiPenjualan::create([
                'no_transaksi' => $this->nomorBerikutnya($sekarang),
                'id_cabang' => $data['id_cabang'],
                'id_user' => $user->id_user,
                'tgl_transaksi' => $sekarang,
                'kanal_penjualan' => $data['kanal_penjualan'],
                'total_omset' => $subtotal,
                // Pesanan marketplace menunggu pencairan dana (rekonsiliasi, PRD 5.8).
                'status' => $online ? 'Menunggu' : 'Lunas',
            ]);

            DetailPenjualan::create([
                'id_penjualan' => $trx->id_penjualan,
                'id_stok' => $stok->id_stok,
                'qty' => $data['jumlah'],
                'harga_satuan' => $harga,
                'subtotal' => $subtotal,
            ]);

            $stok->update([
                'jumlah_stok' => $tersisa - $data['jumlah'],
                'tgl_terjual_terakhir' => $sekarang->toDateString(),
            ]);

            if (! $online) {
                KeuanganService::catatPemasukanPenjualan($trx->load('cabang'));
            }

            return $trx;
        });
    }

    public function tandaiLunas(TransaksiPenjualan $trx): void
    {
        DB::transaction(function () use ($trx) {
            $trx = TransaksiPenjualan::lockForUpdate()->findOrFail($trx->id_penjualan);
            if ($trx->status === 'Lunas') {
                return;
            }
            $trx->update(['status' => 'Lunas']);
            KeuanganService::catatPemasukanPenjualan($trx->load('cabang'));
        });
    }

    private function nomorBerikutnya(Carbon $waktu): string
    {
        $awalan = 'TRX-'.$waktu->format('ym').'-';
        $terakhir = TransaksiPenjualan::where('no_transaksi', 'like', $awalan.'%')->max('no_transaksi');
        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $awalan.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
