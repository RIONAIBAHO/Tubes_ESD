<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\StokController;
use App\Models\Promo;
use App\Models\ReturVoidPenjualan;
use App\Models\TransaksiPenjualan;
use App\Services\PenjualanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalesController extends Controller
{
    public function store(Request $request, PenjualanService $layanan): JsonResponse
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
        ]);

        if (! $user->isOwner()) {
            $data['id_cabang'] = $user->id_cabang;
        }

        $trx = $layanan->catat($user, $data);

        return response()->json(['status' => 'success', 'data' => $trx->load('detail')], 201);
    }

    public function ajukanReturVoid(Request $request, TransaksiPenjualan $transaksi, PenjualanService $layanan): JsonResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['Void', 'Retur'])],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $retur = $layanan->ajukanReturVoid($request->user(), $transaksi, $data['jenis'], $data['alasan']);

        return response()->json(['status' => 'success', 'data' => $retur], 201);
    }

    public function prosesReturVoid(Request $request, ReturVoidPenjualan $retur, PenjualanService $layanan): JsonResponse
    {
        $data = $request->validate(['setuju' => ['required', 'boolean']]);
        $hasil = $layanan->prosesReturVoid($request->user(), $retur, (bool) $data['setuju']);

        return response()->json(['status' => 'success', 'data' => $hasil]);
    }

    public function promoIndex(): JsonResponse
    {
        return response()->json(['status' => 'success', 'data' => Promo::orderByDesc('id_promo')->get()]);
    }

    public function promoStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode_promo' => ['required', 'string', 'max:30', 'unique:promo,kode_promo'],
            'nama_promo' => ['required', 'string', 'max:120'],
            'diskon_persen' => ['required', 'numeric', 'gt:0', 'max:100'],
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'aktif' => ['boolean'],
        ]);
        $data['kode_promo'] = strtoupper(trim($data['kode_promo']));

        $promo = Promo::create($data);

        return response()->json(['status' => 'success', 'data' => $promo], 201);
    }
}
