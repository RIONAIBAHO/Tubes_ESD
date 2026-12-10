<?php

namespace App\Http\Controllers;

use App\Services\Analitik;
use App\Support\Periode;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $periode = Periode::dari($request);
        $idCabang = $this->idCabangFilter($request);
        $analitik = new Analitik($idCabang);

        $ringkas = $analitik->ringkasanPenjualan($periode->mulai, $periode->selesai);
        $deret = $analitik->deretPenjualan();
        $terlaris = $analitik->produkTerlaris($periode->mulai, $periode->selesai, 4);
        $stokCabang = $analitik->stokPerCabang();
        $peringatan = $analitik->peringatan();

        return view('dashboard', [
            'periode' => $periode,
            'idCabang' => $idCabang,
            'cabangList' => $this->cabangToko($request),
            'ringkas' => $ringkas,
            'deret' => $deret,
            'terlaris' => $terlaris,
            'stokCabang' => $stokCabang,
            'totalStok' => (int) $stokCabang->sum('total'),
            'jumlahTidakBergerak' => $peringatan->where('jenis', 'Tidak bergerak')->count(),
            'jumlahMenipis' => $peringatan->whereIn('jenis', ['Menipis', 'Habis'])->count(),
            'namaCabang' => $idCabang ? $stokCabang->first()->nama_cabang ?? 'Cabang' : 'Semua cabang',
        ]);
    }
}
