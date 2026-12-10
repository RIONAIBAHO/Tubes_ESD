<?php

namespace App\Services;

use App\Models\MutasiStokCabang;
use App\Models\PembelianStok;
use App\Models\StockOpname;
use App\Models\StokProduk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScmService
{
    /** Three-Way Matching & Approval Pengadaan Stok Konveksi (PRD 5.3.3 & 5.6). */
    public function prosesPembelian(User $actor, PembelianStok $pembelian, bool $setuju): PembelianStok
    {
        return DB::transaction(function () use ($actor, $pembelian, $setuju) {
            $pembelian = PembelianStok::lockForUpdate()->findOrFail($pembelian->id_pembelian);
            $lama = $pembelian->toArray();

            if ($setuju && ! $pembelian->bukti_transfer) {
                throw ValidationException::withMessages([
                    'bukti_transfer' => 'Bukti transfer full payment wajib diunggah sebelum disetujui (Three-Way Matching).',
                ]);
            }

            $pembelian->update([
                'status_approval' => $setuju ? 'Disetujui' : 'Ditolak',
                'approved_by' => $actor->id_user,
            ]);

            AuditService::catat($actor, $setuju ? 'APPROVE_PEMBELIAN' : 'REJECT_PEMBELIAN', 'pembelian_stok', $pembelian->id_pembelian, $lama, $pembelian->fresh()->toArray());

            return $pembelian->fresh();
        });
    }

    /** Pengajuan selisih stock opname oleh Supervisor Cabang (PRD 5.1 & 5.3.3). */
    public function ajukanOpname(User $user, array $data): StockOpname
    {
        $stok = StokProduk::findOrFail($data['id_stok']);
        if (! $user->isOwner() && $stok->id_cabang !== $user->id_cabang) {
            throw ValidationException::withMessages(['id_stok' => 'Anda hanya dapat mengajukan opname untuk cabang Anda.']);
        }

        $selisih = (int) $data['stok_fisik'] - $stok->jumlah_stok;

        return StockOpname::create([
            'id_stok' => $stok->id_stok,
            'id_user' => $user->id_user,
            'stok_sistem' => $stok->jumlah_stok,
            'stok_fisik' => (int) $data['stok_fisik'],
            'selisih' => $selisih,
            'alasan' => $data['alasan'],
            'status_approval' => 'Menunggu',
        ]);
    }

    /** Approval final stock opname oleh Owner (PRD 5.3.3). */
    public function prosesOpname(User $owner, StockOpname $opname, bool $setuju): StockOpname
    {
        return DB::transaction(function () use ($owner, $opname, $setuju) {
            $opname = StockOpname::lockForUpdate()->findOrFail($opname->id_opname);
            if ($opname->status_approval !== 'Menunggu') {
                throw ValidationException::withMessages(['status' => 'Pengajuan opname sudah diproses sebelumnya.']);
            }

            $stok = StokProduk::lockForUpdate()->findOrFail($opname->id_stok);
            $lama = ['jumlah_stok' => $stok->jumlah_stok];

            if ($setuju) {
                $stok->update(['jumlah_stok' => max(0, $opname->stok_fisik)]);
            }

            $opname->update([
                'status_approval' => $setuju ? 'Disetujui' : 'Ditolak',
                'approved_by' => $owner->id_user,
                'approved_at' => Carbon::now(),
            ]);

            AuditService::catat($owner, $setuju ? 'APPROVE_STOCK_OPNAME' : 'REJECT_STOCK_OPNAME', 'stock_opname', $opname->id_opname, $lama, ['jumlah_stok' => $stok->fresh()->jumlah_stok]);

            return $opname->fresh();
        });
    }

    /** Pembuatan surat jalan mutasi antar cabang (PRD 4.7 & 5.6). */
    public function buatMutasi(User $user, array $data): MutasiStokCabang
    {
        if ((int) $data['id_cabang_asal'] === (int) $data['id_cabang_tujuan']) {
            throw ValidationException::withMessages(['id_cabang_tujuan' => 'Cabang tujuan harus berbeda dengan cabang asal.']);
        }

        return DB::transaction(function () use ($user, $data) {
            $stokAsal = StokProduk::where('id_produk', $data['id_produk'])
                ->where('id_cabang', $data['id_cabang_asal'])
                ->where('ukuran', $data['ukuran'])
                ->lockForUpdate()
                ->first();

            $tersedia = $stokAsal?->jumlah_stok ?? 0;
            if (! $stokAsal || $tersedia < $data['qty']) {
                throw ValidationException::withMessages([
                    'qty' => "Stok cabang asal tidak mencukupi untuk mutasi (tersedia {$tersedia} pcs).",
                ]);
            }

            $stokAsal->update(['jumlah_stok' => $tersedia - $data['qty']]);

            $awalan = 'SJ-'.Carbon::now()->format('ym').'-';
            $terakhir = MutasiStokCabang::where('no_surat_jalan', 'like', $awalan.'%')->max('no_surat_jalan');
            $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

            $mutasi = MutasiStokCabang::create([
                'no_surat_jalan' => $awalan.str_pad((string) $urut, 4, '0', STR_PAD_LEFT),
                'id_produk' => $data['id_produk'],
                'ukuran' => $data['ukuran'],
                'id_cabang_asal' => $data['id_cabang_asal'],
                'id_cabang_tujuan' => $data['id_cabang_tujuan'],
                'qty' => $data['qty'],
                'status' => 'Dikirim',
                'created_by' => $user->id_user,
            ]);

            AuditService::catat($user, 'CREATE_MUTASI_STOK', 'mutasi_stok_cabang', $mutasi->id_mutasi, null, $mutasi->toArray());

            return $mutasi;
        });
    }

    /** Konfirmasi penerimaan mutasi oleh Admin Cabang tujuan (PRD 5.6). */
    public function terimaMutasi(User $user, MutasiStokCabang $mutasi): MutasiStokCabang
    {
        return DB::transaction(function () use ($user, $mutasi) {
            $mutasi = MutasiStokCabang::lockForUpdate()->findOrFail($mutasi->id_mutasi);
            if ($mutasi->status !== 'Dikirim') {
                throw ValidationException::withMessages(['status' => 'Mutasi stok sudah berstatus '.$mutasi->status.'.']);
            }
            if (! $user->isOwner() && $user->id_cabang !== $mutasi->id_cabang_tujuan) {
                throw ValidationException::withMessages(['cabang' => 'Hanya admin cabang tujuan atau Owner yang dapat mengonfirmasi penerimaan.']);
            }

            $stokTujuan = StokProduk::where('id_produk', $mutasi->id_produk)
                ->where('id_cabang', $mutasi->id_cabang_tujuan)
                ->where('ukuran', $mutasi->ukuran)
                ->lockForUpdate()
                ->first();

            $hariIni = Carbon::today()->toDateString();
            if ($stokTujuan) {
                $stokTujuan->update([
                    'jumlah_stok' => $stokTujuan->jumlah_stok + $mutasi->qty,
                    'tgl_masuk_terakhir' => $hariIni,
                ]);
            } else {
                StokProduk::create([
                    'id_produk' => $mutasi->id_produk,
                    'id_cabang' => $mutasi->id_cabang_tujuan,
                    'ukuran' => $mutasi->ukuran,
                    'jumlah_stok' => $mutasi->qty,
                    'tgl_masuk_terakhir' => $hariIni,
                ]);
            }

            $mutasi->update([
                'status' => 'Diterima',
                'received_by' => $user->id_user,
                'received_at' => Carbon::now(),
            ]);

            AuditService::catat($user, 'RECEIVE_MUTASI_STOK', 'mutasi_stok_cabang', $mutasi->id_mutasi, null, $mutasi->fresh()->toArray());

            return $mutasi->fresh();
        });
    }
}
