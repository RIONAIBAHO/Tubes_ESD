<?php

namespace App\Services;

use App\Models\KeuanganOperasional;
use App\Models\StokProduk;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kueri agregasi untuk dashboard, penjualan, keuangan, analisis, dan peringatan stok.
 * Semua kueri otomatis dibatasi ke satu cabang bila $idCabang diisi (Admin Cabang).
 * Agregasi dilakukan di PHP/SQL standar agar jalan di SQLite maupun MySQL.
 */
class Analitik
{
    public function __construct(private ?int $idCabang = null)
    {
    }

    private function qDetail(Carbon $mulai, Carbon $selesai)
    {
        return DB::table('detail_penjualan as d')
            ->join('transaksi_penjualan as t', 't.id_penjualan', '=', 'd.id_penjualan')
            ->whereBetween('t.tgl_transaksi', [$mulai->toDateTimeString(), $selesai->toDateTimeString()])
            ->when($this->idCabang, fn ($q) => $q->where('t.id_cabang', $this->idCabang));
    }

    /** @return array{barang:int, omzet:float, transaksi:int} */
    public function ringkasanPenjualan(Carbon $mulai, Carbon $selesai): array
    {
        $r = $this->qDetail($mulai, $selesai)
            ->selectRaw('COALESCE(SUM(d.qty), 0) as barang, COALESCE(SUM(d.subtotal), 0) as omzet')
            ->first();
        $trx = DB::table('transaksi_penjualan as t')
            ->whereBetween('t.tgl_transaksi', [$mulai->toDateTimeString(), $selesai->toDateTimeString()])
            ->when($this->idCabang, fn ($q) => $q->where('t.id_cabang', $this->idCabang))
            ->count();

        return ['barang' => (int) $r->barang, 'omzet' => (float) $r->omzet, 'transaksi' => $trx];
    }

    /** Persentase perubahan; null bila pembanding nol. */
    public static function pertumbuhan(float $sekarang, float $sebelumnya): ?float
    {
        return $sebelumnya > 0 ? ($sekarang - $sebelumnya) / $sebelumnya * 100 : null;
    }

    /** Deret bulanan 6 bulan terakhir: label, barang terjual, omzet (juta rupiah). */
    public function deretPenjualan(int $jumlahBulan = 6): array
    {
        $label = $barang = $omzet = [];
        for ($i = $jumlahBulan - 1; $i >= 0; $i--) {
            $awal = Carbon::today()->startOfMonth()->subMonthsNoOverflow($i);
            $akhir = $awal->copy()->endOfMonth();
            $r = $this->ringkasanPenjualan($awal, $akhir);
            $label[] = \App\Support\Fmt::bulanPendek($awal->month);
            $barang[] = $r['barang'];
            $omzet[] = round($r['omzet'] / 1_000_000, 1);
        }

        return compact('label', 'barang', 'omzet');
    }

    public function produkTerlaris(Carbon $mulai, Carbon $selesai, ?int $batas = null): Collection
    {
        $q = $this->qDetail($mulai, $selesai)
            ->join('stok_produk as sp', 'sp.id_stok', '=', 'd.id_stok')
            ->join('produk as p', 'p.id_produk', '=', 'sp.id_produk')
            ->join('kategori_barang as k', 'k.id_kategori', '=', 'p.id_kategori')
            ->groupBy('p.id_produk', 'p.nama_produk', 'p.kode_produk', 'p.foto', 'k.nama_kategori')
            ->selectRaw('p.id_produk, p.nama_produk, p.kode_produk, p.foto, k.nama_kategori as kategori, SUM(d.qty) as qty, SUM(d.subtotal) as omzet')
            ->orderByDesc('qty');
        if ($batas) {
            $q->limit($batas);
        }

        return $q->get();
    }

    public function penjualanPerKategori(Carbon $mulai, Carbon $selesai): Collection
    {
        return $this->qDetail($mulai, $selesai)
            ->join('stok_produk as sp', 'sp.id_stok', '=', 'd.id_stok')
            ->join('produk as p', 'p.id_produk', '=', 'sp.id_produk')
            ->join('kategori_barang as k', 'k.id_kategori', '=', 'p.id_kategori')
            ->groupBy('k.id_kategori', 'k.nama_kategori')
            ->selectRaw('k.nama_kategori as kategori, SUM(d.qty) as qty, SUM(d.subtotal) as omzet')
            ->orderByDesc('qty')
            ->get();
    }

    public function penjualanPerCabang(Carbon $mulai, Carbon $selesai): Collection
    {
        return $this->qDetail($mulai, $selesai)
            ->join('cabang as c', 'c.id_cabang', '=', 't.id_cabang')
            ->groupBy('c.id_cabang', 'c.nama_cabang')
            ->selectRaw('c.id_cabang, c.nama_cabang, SUM(d.qty) as qty, SUM(d.subtotal) as omzet')
            ->orderByDesc('qty')
            ->get();
    }

    /** Stok per cabang toko (tanpa gudang pusat) untuk dashboard. */
    public function stokPerCabang(): Collection
    {
        return DB::table('stok_produk as s')
            ->join('cabang as c', 'c.id_cabang', '=', 's.id_cabang')
            ->where('c.is_pusat', false)
            ->when($this->idCabang, fn ($q) => $q->where('c.id_cabang', $this->idCabang))
            ->groupBy('c.id_cabang', 'c.nama_cabang')
            ->selectRaw('c.id_cabang, c.nama_cabang, SUM(s.jumlah_stok) as total')
            ->orderBy('c.id_cabang')
            ->get();
    }

    // ------------------------------------------------------------------ keuangan

    private function qKeuangan(Carbon $mulai, Carbon $selesai)
    {
        return KeuanganOperasional::query()
            ->whereBetween('tgl_catat', [$mulai->toDateString(), $selesai->toDateString()])
            ->when($this->idCabang, fn ($q) => $q->where('id_cabang', $this->idCabang));
    }

    /** @return array{masuk:float, keluar:float, laba:float, margin:float} */
    public function ringkasanKeuangan(Carbon $mulai, Carbon $selesai): array
    {
        $masuk = (float) $this->qKeuangan($mulai, $selesai)->where('jenis_arus', 'Masuk')->sum('nominal');
        $keluar = (float) $this->qKeuangan($mulai, $selesai)->where('jenis_arus', 'Keluar')->sum('nominal');

        return [
            'masuk' => $masuk,
            'keluar' => $keluar,
            'laba' => $masuk - $keluar,
            'margin' => $masuk > 0 ? ($masuk - $keluar) / $masuk * 100 : 0,
        ];
    }

    public function deretKeuangan(int $jumlahBulan = 6): array
    {
        $label = $masuk = $keluar = [];
        for ($i = $jumlahBulan - 1; $i >= 0; $i--) {
            $awal = Carbon::today()->startOfMonth()->subMonthsNoOverflow($i);
            $r = $this->ringkasanKeuangan($awal, $awal->copy()->endOfMonth());
            $label[] = \App\Support\Fmt::bulanPendek($awal->month);
            $masuk[] = round($r['masuk'] / 1_000_000, 1);
            $keluar[] = round($r['keluar'] / 1_000_000, 1);
        }

        return compact('label', 'masuk', 'keluar');
    }

    /** Rincian pengeluaran per pos, terbesar dulu. */
    public function rincianPengeluaran(Carbon $mulai, Carbon $selesai): Collection
    {
        return $this->qKeuangan($mulai, $selesai)
            ->where('jenis_arus', 'Keluar')
            ->get()
            ->groupBy(fn ($k) => $k->posPengeluaran())
            ->map(fn ($g) => (float) $g->sum('nominal'))
            ->sortDesc();
    }

    // ----------------------------------------------------------------- peringatan

    /**
     * Daftar peringatan stok per baris stok (produk x cabang x ukuran), terurut menurut urgensi.
     * jenis: Habis | Menipis | Tidak bergerak (PRD SE-01 & SE-02).
     */
    public function peringatan(): Collection
    {
        $baris = StokProduk::with(['produk.kategori', 'cabang'])
            ->whereHas('cabang', fn ($q) => $q->where('is_pusat', false))
            ->when($this->idCabang, fn ($q) => $q->where('id_cabang', $this->idCabang))
            ->get();

        $pusat = StokProduk::whereHas('cabang', fn ($q) => $q->where('is_pusat', true))
            ->get()
            ->mapWithKeys(fn ($s) => [$s->id_produk.'|'.$s->ukuran => $s->jumlah_stok]);

        // Laju jual 28 hari terakhir per baris stok & cabang mana saja yang menjual produk dalam 30 hari.
        $hariIni = Carbon::now();
        $jual28 = DB::table('detail_penjualan as d')
            ->join('transaksi_penjualan as t', 't.id_penjualan', '=', 'd.id_penjualan')
            ->whereBetween('t.tgl_transaksi', [$hariIni->copy()->subDays(28)->toDateTimeString(), $hariIni->toDateTimeString()])
            ->groupBy('d.id_stok')->selectRaw('d.id_stok, SUM(d.qty) as qty')->pluck('qty', 'id_stok');
        $cabangAktif = DB::table('detail_penjualan as d')
            ->join('transaksi_penjualan as t', 't.id_penjualan', '=', 'd.id_penjualan')
            ->join('stok_produk as s', 's.id_stok', '=', 'd.id_stok')
            ->whereBetween('t.tgl_transaksi', [$hariIni->copy()->subDays(30)->toDateTimeString(), $hariIni->toDateTimeString()])
            ->select('s.id_produk', 's.id_cabang')->distinct()->get()
            ->groupBy('id_produk')->map(fn ($g) => $g->pluck('id_cabang')->all());

        $hasil = collect();
        foreach ($baris as $s) {
            $batas = $s->produk->batas_minimum;
            $jenis = null;
            if ($s->jumlah_stok <= 0) {
                $jenis = 'Habis';
            } elseif ($s->jumlah_stok <= $batas) {
                $jenis = 'Menipis';
            } elseif ($s->isDeadStock()) {
                $jenis = 'Tidak bergerak';
            }
            if (! $jenis) {
                continue;
            }

            $item = ['stok' => $s, 'jenis' => $jenis, 'batas' => $batas, 'umur' => $s->umurHari(), 'qty_saran' => 0, 'sumber' => null];
            if ($jenis === 'Tidak bergerak') {
                $adaCabangLain = collect($cabangAktif[$s->id_produk] ?? [])->contains(fn ($id) => $id !== $s->id_cabang);
                if ($adaCabangLain) {
                    $item['saran'] = 'Pindahkan ke cabang lain';
                } else {
                    $item['saran'] = 'Beri diskon atau bundling';
                }
                $item['sub'] = 'Tidak terjual selama '.$s->umurHari().' hari';
                $item['aksi'] = 'Tinjau';
            } else {
                $target = max($batas * 3, $batas + 1);
                $kurang = max($target - $s->jumlah_stok, 1);
                $stokPusat = (int) ($pusat[$s->id_produk.'|'.$s->ukuran] ?? 0);
                if ($stokPusat >= $batas) {
                    $item['qty_saran'] = min($stokPusat, $kurang);
                    $item['sumber'] = 'pusat';
                    $item['saran'] = 'Transfer '.$item['qty_saran'].' pcs dari pusat';
                    $item['sub'] = 'Stok pusat tersedia '.$stokPusat.' pcs';
                } else {
                    $item['qty_saran'] = $kurang;
                    $item['sumber'] = 'supplier';
                    $item['saran'] = 'Pesan ke supplier '.$kurang.' pcs';
                    $laju = (int) round(($jual28[$s->id_stok] ?? 0) / 4);
                    $item['sub'] = $jenis === 'Habis' && $s->tgl_terjual_terakhir
                        ? 'Stok habis sejak '.\App\Support\Fmt::tanggal($s->tgl_terjual_terakhir)
                        : 'Laju jual rata-rata '.$laju.' pcs per minggu';
                }
                $item['aksi'] = 'Restok';
            }
            $hasil->push((object) $item);
        }

        $urutan = ['Habis' => 0, 'Menipis' => 1, 'Tidak bergerak' => 2];

        return $hasil->sortBy([
            fn ($a, $b) => $urutan[$a->jenis] <=> $urutan[$b->jenis],
            fn ($a, $b) => $a->jenis === 'Tidak bergerak' ? $b->umur <=> $a->umur : $a->stok->jumlah_stok <=> $b->stok->jumlah_stok,
        ])->values();
    }

    /** Hitungan ringan untuk lencana sidebar & notifikasi (tanpa memuat seluruh baris stok). */
    public function lencana(): array
    {
        $dasar = fn () => DB::table('stok_produk as s')
            ->join('cabang as c', 'c.id_cabang', '=', 's.id_cabang')
            ->join('produk as p', 'p.id_produk', '=', 's.id_produk')
            ->where('c.is_pusat', false)
            ->when($this->idCabang, fn ($q) => $q->where('s.id_cabang', $this->idCabang));

        $batas = Carbon::today()->subDays(StokProduk::AMBANG_DEAD_STOCK)->toDateString();
        $perhatian = $dasar()->whereColumn('s.jumlah_stok', '<=', 'p.batas_minimum')->count();
        $tidakBergerak = $dasar()
            ->where('s.jumlah_stok', '>', 0)
            ->whereColumn('s.jumlah_stok', '>', 'p.batas_minimum')
            ->whereRaw('COALESCE(s.tgl_terjual_terakhir, s.tgl_masuk_terakhir) <= ?', [$batas])
            ->count();

        return ['tidak_bergerak' => $tidakBergerak, 'menipis_habis' => $perhatian, 'total' => $tidakBergerak + $perhatian];
    }
}
