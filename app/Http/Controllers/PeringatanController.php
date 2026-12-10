<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\Supplier;
use App\Services\Analitik;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class PeringatanController extends Controller
{
    public function index(Request $request)
    {
        $idCabang = $this->idCabangFilter($request);
        $semuaItem = (new Analitik($idCabang))->peringatan();

        $jumlah = [
            'semua' => $semuaItem->count(),
            'menipis' => $semuaItem->where('jenis', 'Menipis')->count(),
            'tidak_bergerak' => $semuaItem->where('jenis', 'Tidak bergerak')->count(),
            'habis' => $semuaItem->where('jenis', 'Habis')->count(),
        ];

        $tab = in_array($request->query('jenis'), ['menipis', 'tidak_bergerak', 'habis'], true) ? $request->query('jenis') : 'semua';
        $petaJenis = ['menipis' => 'Menipis', 'tidak_bergerak' => 'Tidak bergerak', 'habis' => 'Habis'];
        $item = $tab === 'semua' ? $semuaItem : $semuaItem->where('jenis', $petaJenis[$tab])->values();

        $perHalaman = 5;
        $halaman = max(1, (int) $request->query('page', 1));
        $paginator = new LengthAwarePaginator(
            $item->forPage($halaman, $perHalaman)->values(),
            $item->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('peringatan.index', [
            'paginator' => $paginator,
            'jumlah' => $jumlah,
            'tab' => $tab,
            'idCabang' => $idCabang,
            'cabangList' => $this->cabangToko($request),
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
            'semuaProduk' => Produk::orderBy('nama_produk')->get(['id_produk', 'nama_produk', 'kode_produk']),
            'ukuranList' => StokController::UKURAN,
        ]);
    }
}
