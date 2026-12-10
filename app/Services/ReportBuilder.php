<?php

namespace App\Services;

use App\Models\KeuanganOperasional;
use App\Models\StokProduk;
use App\Models\TransaksiPenjualan;
use App\Support\Fmt;
use Carbon\Carbon;

/** Menyusun data tabular untuk setiap jenis laporan (dipakai unduhan Excel/CSV dan cetak PDF). */
class ReportBuilder
{
    public const JENIS = [
        'penjualan' => ['Laporan penjualan', 'Rincian transaksi, jumlah barang, dan omzet per cabang.', 'receipt'],
        'stok' => ['Laporan stok', 'Posisi stok pusat dan cabang serta produk yang perlu perhatian.', 'package'],
        'keuangan' => ['Laporan keuangan', 'Pemasukan, pengeluaran, dan laba bersih per periode.', 'wallet'],
        'terlaris' => ['Analisis terlaris', 'Peringkat produk dan kategori dengan penjualan tertinggi.', 'trending-up'],
        'per_cabang' => ['Laporan per cabang', 'Perbandingan kinerja Medan Kota, Setia Budi, dan Marelan.', 'store'],
        'peringatan' => ['Laporan peringatan stok', 'Daftar produk menipis, habis, dan tidak bergerak.', 'alert'],
    ];

    /** @return array{judul:string, kolom:string[], baris:array<int, array<int, string|int|float>>} */
    public function bangun(string $jenis, Carbon $mulai, Carbon $selesai, ?int $idCabang): array
    {
        $judul = self::JENIS[$jenis][0] ?? 'Laporan';
        $analitik = new Analitik($idCabang);

        switch ($jenis) {
            case 'penjualan':
                $kolom = ['No. Transaksi', 'Tanggal', 'Cabang', 'Kanal', 'Produk', 'Ukuran', 'Jumlah (pcs)', 'Total (Rp)', 'Status'];
                $baris = [];
                $data = TransaksiPenjualan::with(['cabang', 'detail.stok.produk'])
                    ->whereBetween('tgl_transaksi', [$mulai->toDateTimeString(), $selesai->toDateTimeString()])
                    ->when($idCabang, fn ($q) => $q->where('id_cabang', $idCabang))
                    ->orderBy('tgl_transaksi')->get();
                foreach ($data as $t) {
                    foreach ($t->detail as $d) {
                        $baris[] = [$t->no_transaksi, $t->tgl_transaksi->format('Y-m-d H:i'), $t->cabang->nama_cabang, $t->labelKanal(),
                            $d->stok->produk->nama_produk, $d->stok->ukuran, $d->qty, (int) $d->subtotal, $t->status];
                    }
                }
                break;

            case 'stok':
                $kolom = ['Produk', 'SKU', 'Kategori', 'Cabang', 'Ukuran', 'Stok (pcs)', 'Batas minimum', 'Umur stok (hari)'];
                $baris = StokProduk::with(['produk.kategori', 'cabang'])
                    ->when($idCabang, fn ($q) => $q->where('id_cabang', $idCabang))
                    ->get()
                    ->sortBy(fn ($s) => $s->produk->nama_produk.$s->id_cabang.$s->ukuran)
                    ->map(fn ($s) => [$s->produk->nama_produk, $s->produk->kode_produk, $s->produk->kategori->nama_kategori,
                        $s->cabang->nama_cabang, $s->ukuran, $s->jumlah_stok, $s->produk->batas_minimum, $s->umurHari()])
                    ->values()->all();
                break;

            case 'keuangan':
                $kolom = ['Tanggal', 'Keterangan', 'Jenis', 'Kategori', 'Cabang', 'Nominal (Rp)', 'Status'];
                $baris = KeuanganOperasional::with('cabang')
                    ->whereBetween('tgl_catat', [$mulai->toDateString(), $selesai->toDateString()])
                    ->when($idCabang, fn ($q) => $q->where('id_cabang', $idCabang))
                    ->orderBy('tgl_catat')->get()
                    ->map(fn ($k) => [$k->tgl_catat->format('Y-m-d'), $k->keterangan, $k->jenis_arus === 'Masuk' ? 'Pemasukan' : 'Pengeluaran',
                        str_replace('_', ' ', $k->kategori_kas), $k->cabang->nama_cabang ?? 'Semua cabang',
                        (int) ($k->jenis_arus === 'Masuk' ? $k->nominal : -$k->nominal), $k->status])
                    ->all();
                break;

            case 'terlaris':
                $kolom = ['Peringkat', 'Produk', 'SKU', 'Kategori', 'Terjual (pcs)', 'Omzet (Rp)'];
                $baris = [];
                foreach ($analitik->produkTerlaris($mulai, $selesai) as $i => $p) {
                    $baris[] = [$i + 1, $p->nama_produk, $p->kode_produk, $p->kategori, (int) $p->qty, (int) $p->omzet];
                }
                break;

            case 'per_cabang':
                $kolom = ['Cabang', 'Barang terjual (pcs)', 'Omzet (Rp)', 'Kontribusi omzet'];
                $rows = $analitik->penjualanPerCabang($mulai, $selesai);
                $total = $rows->sum('omzet') ?: 1;
                $baris = $rows->map(fn ($r) => [$r->nama_cabang, (int) $r->qty, (int) $r->omzet, Fmt::persen($r->omzet / $total * 100)])->all();
                break;

            default: // peringatan
                $kolom = ['Produk', 'SKU', 'Ukuran', 'Cabang', 'Stok (pcs)', 'Batas minimum', 'Jenis', 'Saran tindakan'];
                $baris = $analitik->peringatan()
                    ->map(fn ($a) => [$a->stok->produk->nama_produk, $a->stok->produk->kode_produk, $a->stok->ukuran,
                        $a->stok->cabang->nama_cabang, $a->stok->jumlah_stok, $a->batas, $a->jenis, $a->saran])
                    ->all();
        }

        return ['judul' => $judul, 'kolom' => $kolom, 'baris' => $baris];
    }
}
