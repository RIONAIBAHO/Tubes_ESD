<?php

namespace App\Services;

use App\Models\KeuanganOperasional;
use App\Models\Payroll;
use App\Models\PengajuanCutiLembur;
use App\Models\PresensiKaryawan;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HrmService
{
    /** Check-in presensi berbasis waktu server & IP cabang (PRD 4.8 & 5.7). */
    public function checkIn(User $user, ?string $ip = null): PresensiKaryawan
    {
        if (! $user->id_cabang) {
            throw ValidationException::withMessages(['id_cabang' => 'Akun ini tidak terikat ke cabang toko.']);
        }

        $sekarang = Carbon::now();
        $tanggal = $sekarang->toDateString();
        if (PresensiKaryawan::where('id_user', $user->id_user)->whereDate('tanggal', $tanggal)->exists()) {
            throw ValidationException::withMessages(['presensi' => 'Anda sudah melakukan check-in hari ini.']);
        }

        $cabangIp = $user->cabang?->ip_whitelist;
        $clientIp = $ip ?? request()?->ip();
        if ($cabangIp && $clientIp !== $cabangIp) {
            throw ValidationException::withMessages(['ip' => 'Presensi ditolak: perangkat tidak berada pada jaringan cabang.']);
        }

        $batasMasuk = $sekarang->copy()->setTime(9, 0, 0);
        $status = $sekarang->gt($batasMasuk) ? 'Terlambat' : 'Hadir';

        return PresensiKaryawan::create([
            'id_user' => $user->id_user,
            'id_cabang' => $user->id_cabang,
            'tanggal' => $tanggal,
            'jam_masuk' => $sekarang->format('H:i:s'),
            'status_hadir' => $status,
            'ip_cabang' => $clientIp,
        ]);
    }

    /** Check-out presensi berbasis waktu server (PRD 5.7). */
    public function checkOut(User $user): PresensiKaryawan
    {
        $presensi = PresensiKaryawan::where('id_user', $user->id_user)
            ->whereDate('tanggal', Carbon::today()->toDateString())
            ->first();

        if (! $presensi) {
            throw ValidationException::withMessages(['presensi' => 'Anda belum melakukan check-in hari ini.']);
        }
        if ($presensi->jam_pulang) {
            throw ValidationException::withMessages(['presensi' => 'Anda sudah melakukan check-out hari ini.']);
        }

        $presensi->update(['jam_pulang' => Carbon::now()->format('H:i:s')]);

        return $presensi->fresh();
    }

    /** Approval berjenjang cuti & lembur: Supervisor verifikasi -> Owner setujui (PRD 5.3.4). */
    public function prosesPengajuan(User $actor, PengajuanCutiLembur $pengajuan, bool $setuju): PengajuanCutiLembur
    {
        return DB::transaction(function () use ($actor, $pengajuan, $setuju) {
            $pengajuan = PengajuanCutiLembur::lockForUpdate()->findOrFail($pengajuan->id_pengajuan);
            $lama = $pengajuan->toArray();

            if ($actor->isSupervisor()) {
                if ($pengajuan->status_approval !== 'Menunggu') {
                    throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses sebelumnya.']);
                }
                $pengajuan->update([
                    'verified_by' => $actor->id_user,
                    'status_approval' => $setuju ? 'Diverifikasi_Supervisor' : 'Ditolak',
                ]);
            } elseif ($actor->isOwner()) {
                if (! in_array($pengajuan->status_approval, ['Menunggu', 'Diverifikasi_Supervisor'], true)) {
                    throw ValidationException::withMessages(['status' => 'Pengajuan sudah selesai diproses.']);
                }
                $pengajuan->update([
                    'approved_by' => $actor->id_user,
                    'status_approval' => $setuju ? 'Disetujui' : 'Ditolak',
                ]);
            } else {
                abort(403, 'Anda tidak memiliki wewenang memproses pengajuan ini.');
            }

            AuditService::catat($actor, 'PROCESS_CUTI_LEMBUR', 'pengajuan_cuti_lembur', $pengajuan->id_pengajuan, $lama, $pengajuan->fresh()->toArray());

            return $pengajuan->fresh();
        });
    }

    /** Kalkulasi payroll bulanan: gaji pokok + tunjangan lembur + komisi penjualan 1% (PRD 4.8 & 5.7). */
    public function hitungPayrollBulan(string $periodeBulan): array
    {
        $awal = Carbon::createFromFormat('Y-m', $periodeBulan)->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $karyawan = User::whereIn('role', ['Admin_Cabang', 'Supervisor_Cabang'])->get();
        $hasil = [];

        foreach ($karyawan as $u) {
            $jamLembur = (int) PengajuanCutiLembur::where('id_user', $u->id_user)
                ->where('jenis', 'Lembur')
                ->where('status_approval', 'Disetujui')
                ->whereBetween('tgl_mulai', [$awal->toDateString(), $akhir->toDateString()])
                ->sum('durasi');

            $tunjanganLembur = $jamLembur * 25_000;
            $omsetKasir = (float) TransaksiPenjualan::where('id_user', $u->id_user)
                ->where('status', 'Lunas')
                ->whereBetween('tgl_transaksi', [$awal->toDateTimeString(), $akhir->toDateTimeString()])
                ->sum('total_omset');
            $komisi = round($omsetKasir * 0.01, 2);
            $gajiPokok = (float) $u->gaji_pokok;
            $total = $gajiPokok + $tunjanganLembur + $komisi;

            $hasil[] = Payroll::updateOrCreate(
                ['id_user' => $u->id_user, 'periode_bulan' => $periodeBulan],
                [
                    'gaji_pokok' => $gajiPokok,
                    'tunjangan_lembur' => $tunjanganLembur,
                    'komisi_penjualan' => $komisi,
                    'total_gaji' => $total,
                ],
            );
        }

        return $hasil;
    }

    /** Pengesahan payroll oleh Owner & pencatatan otomatis ke jurnal KeuanganOperasional (PRD 5.7). */
    public function setujuiPayroll(User $owner, Payroll $payroll): Payroll
    {
        return DB::transaction(function () use ($owner, $payroll) {
            $payroll = Payroll::lockForUpdate()->with('karyawan')->findOrFail($payroll->id_payroll);
            if ($payroll->status === 'Disetujui') {
                return $payroll;
            }

            $payroll->update([
                'status' => 'Disetujui',
                'approved_by' => $owner->id_user,
                'approved_at' => Carbon::now(),
            ]);

            KeuanganOperasional::create([
                'id_cabang' => $payroll->karyawan->id_cabang,
                'tgl_catat' => Carbon::today()->toDateString(),
                'jenis_arus' => 'Keluar',
                'kategori_kas' => 'Operasional',
                'sub_kategori' => 'Gaji karyawan',
                'nominal' => $payroll->total_gaji,
                'keterangan' => "Payroll {$payroll->periode_bulan} · {$payroll->karyawan->nama_lengkap}",
                'status' => 'Tercatat',
            ]);

            AuditService::catat($owner, 'APPROVE_PAYROLL', 'payroll', $payroll->id_payroll, null, $payroll->fresh()->toArray());

            return $payroll->fresh();
        });
    }
}
