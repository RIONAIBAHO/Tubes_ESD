<?php

namespace App\Http\Controllers;

use App\Models\RiwayatLaporan;
use App\Services\ReportBuilder;
use App\Support\Fmt;
use App\Support\Periode;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $periode = Periode::dari($request);
        $semua = $request->boolean('semua');

        $riwayat = RiwayatLaporan::with('pembuat')->orderByDesc('created_at')->orderByDesc('id_laporan');
        $riwayat = $semua ? $riwayat->paginate(10)->withQueryString() : $riwayat->limit(4)->get();

        return view('laporan.index', [
            'periode' => $periode,
            'jenis' => ReportBuilder::JENIS,
            'riwayat' => $riwayat,
            'semua' => $semua,
            'cabangList' => $this->cabangToko($request),
        ]);
    }

    /** Buat laporan sesuai pilihan, catat ke riwayat, lalu unduh (Excel = CSV, PDF = halaman cetak). */
    public function unduh(Request $request, ReportBuilder $builder)
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(ReportBuilder::JENIS))],
            'periode' => ['nullable', Rule::in(array_keys(Periode::PILIHAN))],
            'format' => ['required', Rule::in(['PDF', 'Excel'])],
            'cabang' => ['nullable', 'integer'],
        ], [], $this->atribut());

        $periode = Periode::dari($data['periode'] ?? null);
        $idCabang = $this->idCabangFilter($request);

        $laporan = RiwayatLaporan::create([
            'id_user' => $request->user()->id_user,
            'jenis' => $data['jenis'],
            'nama_laporan' => ReportBuilder::JENIS[$data['jenis']][0].' '.$this->labelPeriode($periode->mulai, $periode->selesai),
            'periode_awal' => $periode->mulai->toDateString(),
            'periode_akhir' => $periode->selesai->toDateString(),
            'id_cabang' => $idCabang,
            'format' => $data['format'],
        ]);

        return $this->kirim($laporan, $builder);
    }

    /** Unduh ulang laporan dari riwayat. */
    public function unduhRiwayat(RiwayatLaporan $laporan, ReportBuilder $builder)
    {
        return $this->kirim($laporan, $builder);
    }

    private function kirim(RiwayatLaporan $laporan, ReportBuilder $builder)
    {
        $hasil = $builder->bangun(
            $laporan->jenis,
            $laporan->periode_awal->copy()->startOfDay(),
            $laporan->periode_akhir->copy()->endOfDay(),
            $laporan->id_cabang,
        );

        if ($laporan->format === 'PDF') {
            return view('laporan.cetak', [
                'laporan' => $laporan,
                'hasil' => $hasil,
                'rentang' => Fmt::tanggal($laporan->periode_awal).' – '.Fmt::tanggal($laporan->periode_akhir),
                'dibuat' => Fmt::tanggalJam($laporan->created_at),
            ]);
        }

        $nama = str_replace(' ', '-', strtolower($laporan->nama_laporan)).'.csv';

        return new StreamedResponse(function () use ($hasil, $laporan) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 agar Excel membaca karakter dengan benar
            fwrite($out, "sep=;\r\n");
            fputcsv($out, [$laporan->nama_laporan], ';');
            fputcsv($out, [], ';');
            fputcsv($out, $hasil['kolom'], ';');
            foreach ($hasil['baris'] as $baris) {
                fputcsv($out, $baris, ';');
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
        ]);
    }

    private function labelPeriode(Carbon $mulai, Carbon $selesai): string
    {
        if ($mulai->isSameMonth($selesai) && $mulai->day === 1 && $selesai->isSameDay($selesai->copy()->endOfMonth())) {
            return Fmt::bulan($mulai->month).' '.$mulai->year;
        }

        return $mulai->isSameDay($selesai) ? Fmt::tanggal($mulai) : Fmt::tanggal($mulai).' – '.Fmt::tanggal($selesai);
    }
}
