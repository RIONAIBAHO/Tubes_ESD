<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\PengajuanCutiLembur;
use App\Models\PresensiKaryawan;
use App\Models\User;
use App\Services\HrmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HrmController extends Controller
{
    public function presensiIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = PresensiKaryawan::with(['user:id_user,nama_lengkap,role', 'cabang:id_cabang,nama_cabang'])
            ->when($user->isAdminCabang(), fn ($w) => $w->where('id_user', $user->id_user))
            ->when($user->isSupervisor(), fn ($w) => $w->where('id_cabang', $user->id_cabang))
            ->orderByDesc('tanggal')
            ->limit(50)
            ->get();

        return response()->json(['status' => 'success', 'data' => $q]);
    }

    public function checkIn(Request $request, HrmService $hrm): JsonResponse
    {
        $presensi = $hrm->checkIn($request->user(), $request->ip());

        return response()->json(['status' => 'success', 'data' => $presensi], 201);
    }

    public function checkOut(Request $request, HrmService $hrm): JsonResponse
    {
        $presensi = $hrm->checkOut($request->user());

        return response()->json(['status' => 'success', 'data' => $presensi]);
    }

    public function ajukanCutiLembur(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['Cuti', 'Lembur'])],
            'tgl_mulai' => ['required', 'date'],
            'durasi' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $pengajuan = PengajuanCutiLembur::create([
            'id_user' => $request->user()->id_user,
            'jenis' => $data['jenis'],
            'tgl_mulai' => $data['tgl_mulai'],
            'durasi' => $data['durasi'],
            'alasan' => $data['alasan'],
            'status_approval' => 'Menunggu',
        ]);

        return response()->json(['status' => 'success', 'data' => $pengajuan], 201);
    }

    public function prosesCutiLembur(Request $request, PengajuanCutiLembur $pengajuan, HrmService $hrm): JsonResponse
    {
        $data = $request->validate(['setuju' => ['required', 'boolean']]);
        $hasil = $hrm->prosesPengajuan($request->user(), $pengajuan, (bool) $data['setuju']);

        return response()->json(['status' => 'success', 'data' => $hasil]);
    }

    public function hitungPayroll(Request $request, HrmService $hrm): JsonResponse
    {
        $data = $request->validate(['periode_bulan' => ['required', 'regex:/^\d{4}-\d{2}$/']]);
        $hasil = $hrm->hitungPayrollBulan($data['periode_bulan']);

        return response()->json(['status' => 'success', 'data' => $hasil]);
    }

    public function setujuiPayroll(Request $request, Payroll $payroll, HrmService $hrm): JsonResponse
    {
        $hasil = $hrm->setujuiPayroll($request->user(), $payroll);

        return response()->json(['status' => 'success', 'data' => $hasil]);
    }

    /** Privasi data karyawan: hanya Owner atau karyawan bersangkutan yang dapat melihat data sensitif (PRD 5.7). */
    public function profilKaryawan(Request $request, User $karyawan): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->isOwner() && $actor->id_user !== $karyawan->id_user) {
            abort(403, 'Anda tidak diizinkan mengakses data sensitif karyawan lain.');
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id_user' => $karyawan->id_user,
                'nama_lengkap' => $karyawan->nama_lengkap,
                'role' => $karyawan->role,
                'id_cabang' => $karyawan->id_cabang,
                'gaji_pokok' => $karyawan->gaji_pokok,
                'no_rekening_gaji' => $karyawan->no_rekening_gaji,
                'alamat_domisili' => $karyawan->alamat_domisili,
            ],
        ]);
    }
}
