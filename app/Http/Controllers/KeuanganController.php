<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\KeuanganOperasional;
use App\Services\Analitik;
use App\Support\Fmt;
use App\Support\Periode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KeuanganController extends Controller
{
    public const POS_OPERASIONAL = ['Gaji karyawan', 'Sewa dan operasional', 'Pemasaran', 'Operasional lainnya'];

    public function index(Request $request)
    {
        $periode = Periode::dari($request);
        $idCabang = $this->idCabangFilter($request);
        $analitik = new Analitik($idCabang);
        $semua = $request->boolean('semua');

        $ringkas = $analitik->ringkasanKeuangan($periode->mulai, $periode->selesai);
        $rincian = $analitik->rincianPengeluaran($periode->mulai, $periode->selesai);

        $catatan = KeuanganOperasional::with('cabang')
            ->when($idCabang, fn ($q) => $q->where('id_cabang', $idCabang))
            ->when($semua, fn ($q) => $q->whereBetween('tgl_catat', [$periode->mulai->toDateString(), $periode->selesai->toDateString()]))
            ->orderByDesc('tgl_catat')->orderByDesc('id_keuangan');
        $catatan = $semua ? $catatan->paginate(10)->withQueryString() : $catatan->limit(5)->get();

        return view('keuangan.index', [
            'periode' => $periode,
            'idCabang' => $idCabang,
            'cabangList' => $this->cabangToko($request),
            'ringkas' => $ringkas,
            'deret' => $analitik->deretKeuangan(),
            'rincian' => $rincian,
            'maksRincian' => (float) ($rincian->max() ?: 1),
            'catatan' => $catatan,
            'semua' => $semua,
            'cabangSemua' => Cabang::orderBy('id_cabang')->get(),
            'posOperasional' => self::POS_OPERASIONAL,
        ]);
    }

    /** PRD proses 4.0 & 5.1 SoD: Owner full access; Admin Cabang hanya boleh input biaya operasional harian. */
    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'tgl_catat' => ['required', 'date'],
            'jenis_arus' => ['required', Rule::in(['Masuk', 'Keluar'])],
            'kategori_kas' => ['required', Rule::in(['Modal_Usaha', 'Modal_Kerja', 'Penjualan', 'Pembelian_Stok', 'Operasional'])],
            'sub_kategori' => ['nullable', Rule::in(self::POS_OPERASIONAL)],
            'id_cabang' => ['nullable', 'exists:cabang,id_cabang'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'gt' => ':attribute harus lebih dari 0.',
            'exists' => ':attribute tidak valid.',
        ], $this->atribut() + ['tgl_catat' => 'Tanggal']);

        if (! $user->isOwner()) {
            if ($data['jenis_arus'] !== 'Keluar' || $data['kategori_kas'] !== 'Operasional') {
                abort(403, 'Admin Cabang hanya diizinkan mencatat biaya operasional harian.');
            }
            $data['id_cabang'] = $user->id_cabang;
            $data['status'] = 'Menunggu';
        } else {
            $data['status'] = 'Tercatat';
        }

        if ($data['kategori_kas'] !== 'Operasional') {
            $data['sub_kategori'] = null;
        }
        KeuanganOperasional::create($data);

        return $this->sukses(($data['jenis_arus'] === 'Masuk' ? 'Pemasukan ' : 'Pengeluaran ').Fmt::rupiah($data['nominal']).' berhasil dicatat.');
    }

    public function setujui(KeuanganOperasional $keuangan)
    {
        $keuangan->update(['status' => 'Tercatat']);

        return $this->sukses('Catatan keuangan diverifikasi dan dikunci.');
    }
}
