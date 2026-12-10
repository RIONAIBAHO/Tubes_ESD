<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\DetailPenjualan;
use App\Models\KategoriBarang;
use App\Models\Produk;
use App\Models\StokProduk;
use App\Models\Supplier;
use App\Services\StokService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

class StokController extends Controller
{
    public const UKURAN = ['S', 'M', 'L', 'XL', 'XXL'];

    public function index(Request $request)
    {
        $user = $request->user();
        $idCabang = $this->idCabangFilter($request);
        $q = trim((string) $request->query('q'));
        $idKategori = (int) $request->query('kategori');
        $status = (string) $request->query('status');

        $produk = Produk::with(['kategori', 'stok.cabang'])
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama_produk', 'like', "%{$q}%")->orWhere('kode_produk', 'like', "%{$q}%")))
            ->when($idKategori > 0, fn ($w) => $w->where('id_kategori', $idKategori))
            ->orderBy('nama_produk')
            ->get();

        $baris = $produk->map(function (Produk $p) use ($idCabang, $user) {
            $toko = $p->stok->filter(fn ($s) => ! $s->cabang->is_pusat)
                ->when($idCabang, fn ($c) => $c->where('id_cabang', $idCabang));
            $pusat = $p->stok->filter(fn ($s) => $s->cabang->is_pusat);
            $ukuran = $p->stok->pluck('ukuran')->unique()
                ->sortBy(fn ($u) => array_search($u, self::UKURAN, true))->values();

            $status = 'Normal';
            $batas = $p->batas_minimum;
            if ($toko->contains(fn ($s) => $s->jumlah_stok <= 0)) {
                $status = 'Habis';
            } elseif ($toko->contains(fn ($s) => $s->jumlah_stok <= $batas)) {
                $status = 'Menipis';
            } elseif ($toko->isNotEmpty() && $toko->every(fn ($s) => $s->jumlah_stok > $batas * 2)) {
                $status = 'Aman';
            }

            return (object) [
                'produk' => $p,
                'rentang' => $ukuran->isEmpty() ? '—' : ($ukuran->count() === 1 ? $ukuran->first() : $ukuran->first().'–'.$ukuran->last()),
                'stok_pusat' => (int) $pusat->sum('jumlah_stok'),
                'stok_cabang' => (int) $toko->sum('jumlah_stok'),
                'status' => $status,
                'detail' => $this->detailProduk($p, $user->isOwner(), $idCabang),
            ];
        });

        if ($status !== '') {
            $baris = $baris->where('status', $status)->values();
        }

        $perHalaman = 6;
        $halaman = max(1, (int) $request->query('page', 1));
        $paginator = new LengthAwarePaginator(
            $baris->forPage($halaman, $perHalaman)->values(),
            $baris->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $semuaStok = StokProduk::whereHas('cabang', fn ($c) => $user->isOwner() ? $c : $c->where('id_cabang', $user->id_cabang))->sum('jumlah_stok');

        return view('stok.index', [
            'paginator' => $paginator,
            'idCabang' => $idCabang,
            'cabangList' => $this->cabangToko($request),
            'kategoriList' => KategoriBarang::orderBy('nama_kategori')->get(),
            'cabangSemua' => Cabang::orderBy('id_cabang')->get(),
            'ukuranList' => self::UKURAN,
            'q' => $q,
            'idKategori' => $idKategori,
            'status' => $status,
            'totalProduk' => Produk::count(),
            'totalKategori' => Produk::distinct()->count('id_kategori'),
            'totalStok' => (int) $semuaStok,
            'jumlahMenipis' => $baris->whereIn('status', ['Menipis', 'Habis'])->count(),
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
            'semuaProduk' => Produk::orderBy('nama_produk')->get(['id_produk', 'nama_produk', 'kode_produk']),
            'stokOpnameList' => StokProduk::with(['produk', 'cabang'])
                ->when(! $user->isOwner(), fn ($q) => $q->where('id_cabang', $user->id_cabang))
                ->orderBy('id_produk')
                ->get(),
        ]);
    }

    private function detailProduk(Produk $p, bool $owner, ?int $idCabang): array
    {
        $matriks = [];
        foreach ($p->stok->sortBy('id_cabang') as $s) {
            if ($idCabang && ! $s->cabang->is_pusat && $s->id_cabang !== $idCabang) {
                continue;
            }
            $matriks[$s->cabang->nama_cabang][$s->ukuran] = $s->jumlah_stok;
        }

        return [
            'id' => $p->id_produk,
            'nama' => $p->nama_produk,
            'sku' => $p->kode_produk,
            'kategori' => $p->kategori->nama_kategori,
            'id_kategori' => $p->id_kategori,
            'warna' => $p->warna ?: '—',
            'harga_beli' => $owner ? (float) $p->harga_beli : null,
            'harga_jual' => (float) $p->harga_jual,
            'batas' => $p->batas_minimum,
            'matriks' => $matriks,
        ];
    }

    public function store(Request $request, StokService $layanan)
    {
        $data = $request->validate([
            'nama_produk' => ['required', 'string', 'max:120'],
            'kode_produk' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-_.]+$/'],
            'id_kategori' => ['required'],
            'kategori_baru' => ['nullable', 'string', 'max:80'],
            'ukuran' => ['required', Rule::in(self::UKURAN)],
            'warna' => ['nullable', 'string', 'max:40'],
            'id_cabang' => ['required', 'exists:cabang,id_cabang'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_awal' => ['required', 'integer', 'min:0'],
        ], $this->pesan(), $this->atribut());

        if ($data['id_kategori'] === '__baru') {
            $request->validate(['kategori_baru' => ['required', 'string', 'max:80']], $this->pesan(), $this->atribut());
            $data['id_kategori'] = KategoriBarang::firstOrCreate(['nama_kategori' => trim($data['kategori_baru'])])->id_kategori;
        } elseif (! KategoriBarang::whereKey($data['id_kategori'])->exists()) {
            return back()->withErrors(['id_kategori' => 'Kategori tidak ditemukan.'])->withInput();
        }

        $layanan->tambahProduk($data);

        return $this->sukses('Produk '.$data['nama_produk'].' berhasil disimpan.');
    }

    public function update(Request $request, Produk $produk)
    {
        $data = $request->validate([
            'nama_produk' => ['required', 'string', 'max:120'],
            'kode_produk' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-_.]+$/', Rule::unique('produk', 'kode_produk')->ignore($produk->id_produk, 'id_produk')],
            'id_kategori' => ['required', 'exists:kategori_barang,id_kategori'],
            'warna' => ['nullable', 'string', 'max:40'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'batas_minimum' => ['required', 'integer', 'min:0'],
        ], $this->pesan(), $this->atribut());

        $produk->update($data);

        return $this->sukses('Produk '.$produk->nama_produk.' berhasil diperbarui.');
    }

    public function destroy(Produk $produk)
    {
        $dipakai = DetailPenjualan::whereHas('stok', fn ($q) => $q->where('id_produk', $produk->id_produk))->exists();
        if ($dipakai) {
            return back()->withErrors(['hapus' => 'Produk sudah memiliki riwayat penjualan sehingga tidak dapat dihapus.']);
        }
        $nama = $produk->nama_produk;
        $produk->delete();

        return $this->sukses("Produk {$nama} dihapus.");
    }

    /** Penerimaan stok dari supplier (atau transfer dari pusat) — PRD proses 2.0. */
    public function terima(Request $request, StokService $layanan)
    {
        $user = $request->user();
        $data = $request->validate([
            'id_produk' => ['required', 'exists:produk,id_produk'],
            'id_cabang' => ['required', 'exists:cabang,id_cabang'],
            'ukuran' => ['required', Rule::in(self::UKURAN)],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'sumber' => ['required', Rule::in(['supplier', 'pusat'])],
            'id_supplier' => ['required_if:sumber,supplier', 'nullable', 'exists:supplier,id_supplier'],
            'total_bayar' => ['nullable', 'numeric', 'min:0'],
            'bukti_transfer' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], $this->pesan() + [
            'bukti_transfer.max' => 'Ukuran bukti transfer maksimal 2 MB.',
            'bukti_transfer.mimes' => 'Bukti transfer harus berformat .jpg, .jpeg, .png, atau .pdf.',
            'id_supplier.required_if' => 'Pilih supplier untuk pembelian.',
        ], $this->atribut());

        // Admin Cabang hanya boleh memutasi stok cabangnya sendiri (PRD 5.6).
        if (! $user->isOwner()) {
            $data['id_cabang'] = $user->id_cabang;
        }
        if ($data['sumber'] === 'pusat' && Cabang::whereKey($data['id_cabang'])->value('is_pusat')) {
            return back()->withErrors(['id_cabang' => 'Pilih cabang tujuan selain gudang pusat untuk transfer.'])->withInput();
        }

        $layanan->terimaStok($user, $data, $request->file('bukti_transfer'));

        return $this->sukses('Penerimaan '.$data['jumlah'].' pcs berhasil disimpan dan stok diperbarui.');
    }

    private function pesan(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min' => ':attribute tidak boleh kurang dari :min.',
            'max' => ':attribute terlalu panjang/besar.',
            'exists' => ':attribute tidak valid.',
            'unique' => ':attribute sudah digunakan.',
            'regex' => 'Format :attribute tidak valid.',
        ];
    }
}
