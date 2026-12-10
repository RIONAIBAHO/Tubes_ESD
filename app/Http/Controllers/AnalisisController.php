<?php

namespace App\Http\Controllers;

use App\Services\Analitik;
use App\Support\Chart;
use App\Support\Fmt;
use App\Support\Periode;
use Illuminate\Http\Request;

class AnalisisController extends Controller
{
    public function index(Request $request)
    {
        $periode = Periode::dari($request);
        $idCabang = $this->idCabangFilter($request);
        $a = new Analitik($idCabang);
        $semua = $request->boolean('semua');

        $peringkat = $a->produkTerlaris($periode->mulai, $periode->selesai);
        $peringkatLalu = $a->produkTerlaris($periode->mulaiSebelumnya, $periode->selesaiSebelumnya)->keyBy('id_produk');
        $kategori = $a->penjualanPerKategori($periode->mulai, $periode->selesai);
        $ringkas = $a->ringkasanPenjualan($periode->mulai, $periode->selesai);
        $lalu = $a->ringkasanPenjualan($periode->mulaiSebelumnya, $periode->selesaiSebelumnya);

        $totalQty = max((int) $kategori->sum('qty'), 1);
        $totalOmzet = max((float) $peringkat->sum('omzet'), 1);

        // Donat: 4 kategori teratas + "Lainnya".
        $irisan = $kategori->take(4)->map(fn ($k) => ['label' => $k->kategori, 'nilai' => (float) $k->qty, 'qty' => (int) $k->qty])->values()->all();
        $sisa = $kategori->slice(4)->sum('qty');
        if ($sisa > 0) {
            $irisan[] = ['label' => 'Lainnya', 'nilai' => (float) $sisa, 'qty' => (int) $sisa];
        }

        // Wawasan otomatis.
        $teratas = $peringkat->first();
        $terendah = $peringkat->count() > 1 ? $peringkat->last() : null;
        $naik = null;
        foreach ($peringkat as $p) {
            $lama = $peringkatLalu[$p->id_produk]->qty ?? 0;
            $g = Analitik::pertumbuhan((float) $p->qty, (float) $lama);
            if ($g !== null && $g > 0 && ($naik === null || $g > $naik['persen'])) {
                $naik = ['nama' => $p->nama_produk, 'persen' => $g];
            }
        }
        $deadStock = $a->lencana()['tidak_bergerak'];

        return view('analisis.index', [
            'periode' => $periode,
            'idCabang' => $idCabang,
            'cabangList' => $this->cabangToko($request),
            'semua' => $semua,
            'peringkat' => $semua ? $peringkat : $peringkat->take(4),
            'maksQty' => (int) ($peringkat->max('qty') ?: 1),
            'teratas' => $teratas,
            'kategoriTeratas' => $kategori->first(),
            'totalQty' => $totalQty,
            'tumbuh' => Analitik::pertumbuhan($ringkas['omzet'], $lalu['omzet']),
            'irisan' => $irisan,
            'donat' => Chart::donat($irisan, Fmt::angka($ringkas['barang']), 'barang', 'Penjualan per kategori'),
            'wawasan' => [
                'teratas' => $teratas ? $teratas->nama_produk.' menyumbang '.Fmt::persen($teratas->omzet / $totalOmzet * 100).' omzet periode ini.' : 'Belum ada penjualan pada periode ini.',
                'naik' => $naik ? $naik['nama'].' naik '.Fmt::angka($naik['persen'], 0).'% dibanding '.$periode->labelSebelumnya.'.' : 'Belum ada produk dengan kenaikan penjualan dibanding '.$periode->labelSebelumnya.'.',
                'naikNama' => $naik['nama'] ?? 'Tren naik',
                'promo' => $terendah
                    ? $terendah->nama_produk.' di peringkat terakhir, pertimbangkan bundling'.($deadStock > 0 ? " bersama {$deadStock} item dead stock." : '.')
                    : 'Data belum cukup untuk rekomendasi promosi.',
            ],
        ]);
    }
}
