<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Services\CrmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrmController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = Pelanggan::query()
            ->when($request->query('tipe'), fn ($q, $t) => $q->where('tipe_pembeli', $t))
            ->when($request->query('kanal'), fn ($q, $k) => $q->where('kanal_asal', $k))
            ->orderByDesc('total_poin')
            ->paginate(20);

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    public function store(Request $request, CrmService $crm): JsonResponse
    {
        $data = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'no_wa' => ['required', 'string', 'max:20'],
            'tipe_pembeli' => ['nullable', Rule::in(['Ritel', 'Reseller'])],
            'kanal_asal' => ['nullable', Rule::in(['Offline', 'Facebook', 'Instagram', 'TikTok', 'Shopee', 'Tokopedia'])],
            'username_marketplace' => ['nullable', 'string', 'max:80'],
        ]);

        $pelanggan = $crm->simpan($data);

        return response()->json(['status' => 'success', 'data' => $pelanggan], 201);
    }

    public function broadcast(Pelanggan $pelanggan, CrmService $crm): JsonResponse
    {
        $hasil = $crm->siapkanBroadcast($pelanggan);

        return response()->json(['status' => 'success', 'data' => $hasil]);
    }

    public function kpi(CrmService $crm): JsonResponse
    {
        return response()->json(['status' => 'success', 'data' => $crm->kpi()]);
    }

    /** Bulk export data pelanggan dikunci eksklusif untuk Owner (PRD 5.5). */
    public function export(): StreamedResponse
    {
        $rows = Pelanggan::orderBy('nama_pelanggan')->get();

        return new StreamedResponse(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Nama', 'No. WhatsApp', 'Tipe', 'Kanal Asal', 'Username Marketplace', 'Poin'], ';');
            foreach ($rows as $p) {
                fputcsv($out, [$p->id_pelanggan, $p->nama_pelanggan, $p->no_wa, $p->tipe_pembeli, $p->kanal_asal, $p->username_marketplace, $p->total_poin], ';');
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="pelanggan-bels-fashion.csv"',
        ]);
    }
}
