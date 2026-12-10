<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MutasiStokCabang;
use App\Models\PembelianStok;
use App\Models\ReturVoidPenjualan;
use App\Models\StockOpname;
use App\Services\PenjualanService;
use App\Services\ScmService;
use Illuminate\Http\Request;

class AuditWebController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $opname = StockOpname::with(['stok.produk', 'stok.cabang', 'pelapor'])
            ->when(! $user->isOwner(), fn ($q) => $q->whereHas('stok', fn ($s) => $s->where('id_cabang', $user->id_cabang)))
            ->orderByDesc('id_opname')
            ->limit(15)
            ->get();

        $mutasi = MutasiStokCabang::with(['produk', 'cabangAsal', 'cabangTujuan'])
            ->when(! $user->isOwner(), fn ($q) => $q->where(fn ($w) => $w->where('id_cabang_asal', $user->id_cabang)->orWhere('id_cabang_tujuan', $user->id_cabang)))
            ->orderByDesc('id_mutasi')
            ->limit(15)
            ->get();

        $retur = ReturVoidPenjualan::with(['penjualan.cabang', 'pemohon'])
            ->when(! $user->isOwner(), fn ($q) => $q->whereHas('penjualan', fn ($p) => $p->where('id_cabang', $user->id_cabang)))
            ->orderByDesc('id_retur')
            ->limit(15)
            ->get();

        $pembelian = $user->isOwner()
            ? PembelianStok::where('status_approval', 'Menunggu')->orderByDesc('id_pembelian')->limit(10)->get()
            : collect();

        $logs = $user->isOwner()
            ? AuditLog::with('user')->orderByDesc('id_log')->limit(20)->get()
            : collect();

        return view('audit.index', compact('opname', 'mutasi', 'retur', 'pembelian', 'logs'));
    }

    public function ajukanOpname(Request $request, ScmService $scm)
    {
        $data = $request->validate([
            'id_stok' => ['required', 'exists:stok_produk,id_stok'],
            'stok_fisik' => ['required', 'integer', 'min:0'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $scm->ajukanOpname($request->user(), $data);

        return $this->sukses('Pengajuan selisih stock opname dikirim untuk disetujui Owner.');
    }

    public function prosesOpname(Request $request, StockOpname $opname, ScmService $scm)
    {
        $scm->prosesOpname($request->user(), $opname, $request->boolean('setuju', true));

        return $this->sukses('Status stock opname diperbarui.');
    }

    public function buatMutasi(Request $request, ScmService $scm)
    {
        $data = $request->validate([
            'id_produk' => ['required', 'exists:produk,id_produk'],
            'ukuran' => ['required', 'in:S,M,L,XL,XXL'],
            'id_cabang_asal' => ['required', 'exists:cabang,id_cabang'],
            'id_cabang_tujuan' => ['required', 'exists:cabang,id_cabang'],
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        if (! $request->user()->isOwner()) {
            $data['id_cabang_asal'] = $request->user()->id_cabang;
        }

        $mutasi = $scm->buatMutasi($request->user(), $data);

        return $this->sukses("Surat jalan {$mutasi->no_surat_jalan} berhasil dibuat.");
    }

    public function terimaMutasi(Request $request, MutasiStokCabang $mutasi, ScmService $scm)
    {
        $scm->terimaMutasi($request->user(), $mutasi);

        return $this->sukses("Mutasi {$mutasi->no_surat_jalan} dikonfirmasi diterima.");
    }

    public function prosesReturVoid(Request $request, ReturVoidPenjualan $retur, PenjualanService $layanan)
    {
        $layanan->prosesReturVoid($request->user(), $retur, $request->boolean('setuju', true));

        return $this->sukses('Permintaan retur/void telah diproses.');
    }

    public function prosesPembelian(Request $request, PembelianStok $pembelian, ScmService $scm)
    {
        $scm->prosesPembelian($request->user(), $pembelian, $request->boolean('setuju', true));

        return $this->sukses('Status pengadaan stok diperbarui.');
    }
}
