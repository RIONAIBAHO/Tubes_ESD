<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\Promo;
use App\Models\StokProduk;
use App\Models\TransaksiPenjualan;
use App\Services\Analitik;
use App\Services\PenjualanService;
use App\Support\Fmt;
use App\Support\Periode;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PenjualanController extends Controller
{
    public function index(Request $request)
    {
        $periode = Periode::dari($request);
        $idCabang = $this->idCabangFilter($request);
        $analitik = new Analitik($idCabang);
        $semua = $request->boolean('semua');

        $ringkas = $analitik->ringkasanPenjualan($periode->mulai, $periode->selesai);
        $sebelumnya = $analitik->ringkasanPenjualan($periode->mulaiSebelumnya, $periode->selesaiSebelumnya);
        $deret = $analitik->deretPenjualan();
        $perCabang = $analitik->penjualanPerCabang($periode->mulai, $periode->selesai);

        $transaksi = TransaksiPenjualan::with(['cabang', 'detail.stok.produk.kategori'])
            ->when($idCabang, fn ($q) => $q->where('id_cabang', $idCabang))
            ->when($semua, fn ($q) => $q->whereBetween('tgl_transaksi', [$periode->mulai->toDateTimeString(), $periode->selesai->toDateTimeString()]))
            ->orderByDesc('tgl_transaksi')->orderByDesc('id_penjualan');
        $transaksi = $semua ? $transaksi->paginate(10)->withQueryString() : $transaksi->limit(5)->get();

        return view('penjualan.index', [
            'periode' => $periode,
            'idCabang' => $idCabang,
            'cabangList' => $this->cabangToko($request),
            'ringkas' => $ringkas,
            'tumbuh' => Analitik::pertumbuhan($ringkas['omzet'], $sebelumnya['omzet']),
            'deret' => $deret,
            'perCabang' => $perCabang,
            'totalPerCabang' => (int) $perCabang->sum('qty'),
            'transaksi' => $transaksi,
            'semua' => $semua,
            'katalog' => $this->katalog($request),
            'kanal' => TransaksiPenjualan::KANAL,
            'pelangganList' => Pelanggan::orderBy('nama_pelanggan')->get(['id_pelanggan', 'nama_pelanggan', 'no_wa', 'tipe_pembeli']),
            'promoList' => Promo::where('aktif', true)->orderBy('kode_promo')->get(),
        ]);
    }

    /** Katalog stok toko untuk form kasir: produk -> harga & sisa stok per cabang/ukuran. */
    private function katalog(Request $request): array
    {
        $user = $request->user();
        $stok = StokProduk::with(['produk', 'cabang'])
            ->whereHas('cabang', fn ($q) => $q->where('is_pusat', false))
            ->when(! $user->isOwner(), fn ($q) => $q->where('id_cabang', $user->id_cabang))
            ->get();

        return $stok->groupBy('id_produk')->map(function ($g) {
            $p = $g->first()->produk;

            return [
                'id' => $p->id_produk,
                'nama' => $p->nama_produk,
                'sku' => $p->kode_produk,
                'harga' => (float) $p->harga_jual,
                'stok' => $g->groupBy('id_cabang')->map(fn ($c) => $c->pluck('jumlah_stok', 'ukuran'))->all(),
            ];
        })->sortBy('nama')->values()->all();
    }

    public function store(Request $request, PenjualanService $layanan)
    {
        $user = $request->user();
        $data = $request->validate([
            'id_produk' => ['required', 'exists:produk,id_produk'],
            'ukuran' => ['required', Rule::in(StokController::UKURAN)],
            'jumlah' => ['required', 'integer', 'min:1'],
            'id_cabang' => ['required', 'exists:cabang,id_cabang'],
            'kanal_penjualan' => ['required', Rule::in(array_keys(TransaksiPenjualan::KANAL))],
            'id_pelanggan' => ['nullable', 'exists:pelanggan,id_pelanggan'],
            'kode_promo' => ['nullable', 'string', 'max:30'],
            'diskon_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pin_otorisasi' => ['nullable', 'string', 'max:20'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ], [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min' => ':attribute minimal :min.',
            'exists' => ':attribute tidak valid.',
        ], $this->atribut());

        // Admin hanya boleh menjual dari stok cabangnya sendiri.
        if (! $user->isOwner()) {
            $data['id_cabang'] = $user->id_cabang;
        }

        $trx = $layanan->catat($user, $data);

        return $this->sukses("Penjualan {$trx->no_transaksi} sebesar ".Fmt::rupiah($trx->total_omset).' berhasil dicatat. Stok diperbarui.');
    }

    public function lunas(Request $request, TransaksiPenjualan $transaksi, PenjualanService $layanan)
    {
        $user = $request->user();
        if (! $user->isOwner() && $transaksi->id_cabang !== $user->id_cabang) {
            abort(403);
        }
        $layanan->tandaiLunas($transaksi);

        return $this->sukses("{$transaksi->no_transaksi} ditandai lunas dan dicatat ke keuangan.");
    }

    public function ajukanReturVoid(Request $request, TransaksiPenjualan $transaksi, PenjualanService $layanan)
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['Void', 'Retur'])],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $layanan->ajukanReturVoid($request->user(), $transaksi, $data['jenis'], $data['alasan']);

        return $this->sukses("Pengajuan {$data['jenis']} untuk {$transaksi->no_transaksi} dikirim ke Supervisor/Owner.");
    }
}
