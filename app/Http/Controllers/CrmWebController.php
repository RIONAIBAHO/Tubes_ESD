<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\TransaksiPenjualan;
use App\Services\CrmService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrmWebController extends Controller
{
    public function index(Request $request, CrmService $crm)
    {
        $q = trim((string) $request->query('q'));
        $tipe = (string) $request->query('tipe');
        $kanal = (string) $request->query('kanal');

        $pelanggan = Pelanggan::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama_pelanggan', 'like', "%{$q}%")->orWhere('no_wa', 'like', "%{$q}%")))
            ->when($tipe !== '', fn ($w) => $w->where('tipe_pembeli', $tipe))
            ->when($kanal !== '', fn ($w) => $w->where('kanal_asal', $kanal))
            ->orderByDesc('total_poin')
            ->paginate(10)
            ->withQueryString();

        return view('crm.index', [
            'pelanggan' => $pelanggan,
            'kpi' => $crm->kpi(),
            'kanalList' => array_keys(TransaksiPenjualan::KANAL),
            'q' => $q,
            'tipe' => $tipe,
            'kanal' => $kanal,
        ]);
    }

    public function store(Request $request, CrmService $crm)
    {
        $data = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'no_wa' => ['required', 'string', 'max:20'],
            'tipe_pembeli' => ['required', Rule::in(['Ritel', 'Reseller'])],
            'kanal_asal' => ['required', Rule::in(array_keys(TransaksiPenjualan::KANAL))],
            'username_marketplace' => ['nullable', 'string', 'max:80'],
        ], ['required' => ':attribute wajib diisi.'], [
            'nama_pelanggan' => 'Nama pelanggan',
            'no_wa' => 'No. WhatsApp',
            'tipe_pembeli' => 'Tipe pembeli',
            'kanal_asal' => 'Kanal asal',
            'username_marketplace' => 'Username marketplace',
        ]);

        $p = $crm->simpan($data);

        return $this->sukses("Pelanggan {$p->nama_pelanggan} berhasil ditambahkan ({$p->no_wa}).");
    }

    public function broadcast(Pelanggan $pelanggan, CrmService $crm)
    {
        $hasil = $crm->siapkanBroadcast($pelanggan);

        return redirect()->route('crm.index')->with([
            'sukses' => "Broadcast katalog siap untuk {$pelanggan->nama_pelanggan}.",
            'wa_url' => $hasil['wa_url'],
        ]);
    }

    public function export(): StreamedResponse
    {
        $rows = Pelanggan::orderBy('nama_pelanggan')->get();

        return new StreamedResponse(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fwrite($out, "sep=;\r\n");
            fputcsv($out, ['ID', 'Nama', 'No. WhatsApp', 'Tipe', 'Kanal Asal', 'Username Marketplace', 'Total Poin'], ';');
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
