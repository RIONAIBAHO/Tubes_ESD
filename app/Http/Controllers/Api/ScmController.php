<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\StokController;
use App\Models\MutasiStokCabang;
use App\Models\PembelianStok;
use App\Models\StockOpname;
use App\Services\Analitik;
use App\Services\ScmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScmController extends Controller
{
    public function prosesPembelian(Request $request, PembelianStok $pembelian, ScmService $scm): JsonResponse
    {
        $data = $request->validate(['setuju' => ['required', 'boolean']]);
        $hasil = $scm->prosesPembelian($request->user(), $pembelian, (bool) $data['setuju']);

        return response()->json(['status' => 'success', 'data' => $hasil]);
    }

    public function ajukanOpname(Request $request, ScmService $scm): JsonResponse
    {
        $data = $request->validate([
            'id_stok' => ['required', 'exists:stok_produk,id_stok'],
            'stok_fisik' => ['required', 'integer', 'min:0'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $opname = $scm->ajukanOpname($request->user(), $data);

        return response()->json(['status' => 'success', 'data' => $opname], 201);
    }

    public function prosesOpname(Request $request, StockOpname $opname, ScmService $scm): JsonResponse
    {
        $data = $request->validate(['setuju' => ['required', 'boolean']]);
        $hasil = $scm->prosesOpname($request->user(), $opname, (bool) $data['setuju']);

        return response()->json(['status' => 'success', 'data' => $hasil]);
    }

    public function buatMutasi(Request $request, ScmService $scm): JsonResponse
    {
        $data = $request->validate([
            'id_produk' => ['required', 'exists:produk,id_produk'],
            'ukuran' => ['required', Rule::in(StokController::UKURAN)],
            'id_cabang_asal' => ['required', 'exists:cabang,id_cabang'],
            'id_cabang_tujuan' => ['required', 'exists:cabang,id_cabang'],
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        if (! $request->user()->isOwner()) {
            $data['id_cabang_asal'] = $request->user()->id_cabang;
        }

        $mutasi = $scm->buatMutasi($request->user(), $data);

        return response()->json(['status' => 'success', 'data' => $mutasi], 201);
    }

    public function terimaMutasi(Request $request, MutasiStokCabang $mutasi, ScmService $scm): JsonResponse
    {
        $hasil = $scm->terimaMutasi($request->user(), $mutasi);

        return response()->json(['status' => 'success', 'data' => $hasil]);
    }

    public function deadStock(Request $request): JsonResponse
    {
        $idCabang = $this->idCabangFilter($request);
        $items = (new Analitik($idCabang))->peringatan()->where('jenis', 'Tidak bergerak')->values();
        $modalTertahan = $items->sum(fn ($i) => $i->stok->jumlah_stok * $i->stok->produk->harga_beli);

        return response()->json([
            'status' => 'success',
            'total_item' => $items->count(),
            'estimasi_modal_tertahan' => (float) $modalTertahan,
            'data' => $items,
        ]);
    }
}
