<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use App\Models\PengajuanCutiLembur;
use App\Models\PresensiKaryawan;
use App\Services\HrmService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HrmWebController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $hariIni = Carbon::today()->toDateString();

        $presensiHariIni = PresensiKaryawan::where('id_user', $user->id_user)
            ->whereDate('tanggal', $hariIni)
            ->first();

        $riwayatPresensi = PresensiKaryawan::with(['user', 'cabang'])
            ->when($user->isAdminCabang(), fn ($q) => $q->where('id_user', $user->id_user))
            ->when($user->isSupervisor(), fn ($q) => $q->where('id_cabang', $user->id_cabang))
            ->orderByDesc('tanggal')
            ->limit(15)
            ->get();

        $pengajuan = PengajuanCutiLembur::with(['karyawan.cabang'])
            ->when($user->isAdminCabang(), fn ($q) => $q->where('id_user', $user->id_user))
            ->when($user->isSupervisor(), fn ($q) => $q->whereHas('karyawan', fn ($k) => $k->where('id_cabang', $user->id_cabang)))
            ->orderByDesc('id_pengajuan')
            ->limit(15)
            ->get();

        $periodeBulan = $request->query('periode_bulan', Carbon::now()->format('Y-m'));
        $payroll = $user->isOwner()
            ? Payroll::with('karyawan.cabang')->where('periode_bulan', $periodeBulan)->orderBy('id_user')->get()
            : collect();

        return view('hrm.index', [
            'presensiHariIni' => $presensiHariIni,
            'riwayatPresensi' => $riwayatPresensi,
            'pengajuan' => $pengajuan,
            'payroll' => $payroll,
            'periodeBulan' => $periodeBulan,
        ]);
    }

    public function checkIn(Request $request, HrmService $hrm)
    {
        $p = $hrm->checkIn($request->user(), $request->ip());

        return $this->sukses("Check-in berhasil pada {$p->jam_masuk} ({$p->status_hadir}).");
    }

    public function checkOut(Request $request, HrmService $hrm)
    {
        $p = $hrm->checkOut($request->user());

        return $this->sukses("Check-out berhasil pada {$p->jam_pulang}.");
    }

    public function ajukanCutiLembur(Request $request)
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['Cuti', 'Lembur'])],
            'tgl_mulai' => ['required', 'date'],
            'durasi' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'max:255'],
        ], ['required' => ':attribute wajib diisi.']);

        PengajuanCutiLembur::create([
            'id_user' => $request->user()->id_user,
            'jenis' => $data['jenis'],
            'tgl_mulai' => $data['tgl_mulai'],
            'durasi' => $data['durasi'],
            'alasan' => $data['alasan'],
            'status_approval' => 'Menunggu',
        ]);

        return $this->sukses('Pengajuan '.$data['jenis'].' berhasil dikirim untuk diverifikasi.');
    }

    public function prosesCutiLembur(Request $request, PengajuanCutiLembur $pengajuan, HrmService $hrm)
    {
        $setuju = $request->boolean('setuju', true);
        $hasil = $hrm->prosesPengajuan($request->user(), $pengajuan, $setuju);

        return $this->sukses('Pengajuan diperbarui ke status: '.str_replace('_', ' ', $hasil->status_approval).'.');
    }

    public function hitungPayroll(Request $request, HrmService $hrm)
    {
        $data = $request->validate(['periode_bulan' => ['required', 'regex:/^\d{4}-\d{2}$/']]);
        $hrm->hitungPayrollBulan($data['periode_bulan']);

        return redirect()->route('hrm.index', ['periode_bulan' => $data['periode_bulan']])
            ->with('sukses', 'Rekapitulasi payroll periode '.$data['periode_bulan'].' berhasil dihitung.');
    }

    public function setujuiPayroll(Request $request, Payroll $payroll, HrmService $hrm)
    {
        $hrm->setujuiPayroll($request->user(), $payroll);

        return $this->sukses('Payroll disetujui dan dicatat otomatis ke jurnal keuangan.');
    }
}
