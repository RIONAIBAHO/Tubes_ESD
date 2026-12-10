<?php

namespace App\Services;

use App\Models\DetailPenjualan;
use App\Models\Pelanggan;
use App\Models\Promo;
use App\Models\ReturVoidPenjualan;
use App\Models\StokProduk;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PenjualanService
{
    /**
     * PRD proses 3.0 + 5.2.1 (Real-Time Stock Guard) + 5.3.1 (Override Diskon) + 5.8 (Price Lock & Promo):
     * cek stok >= qty -> validasi promo/diskon -> simpan transaksi -> kurangi stok -> update tgl_terjual_terakhir -> catat pemasukan.
     *
     * @param  array{id_produk:int, ukuran:string, jumlah:int, id_cabang:int, kanal_penjualan:string, id_pelanggan?:int|null, kode_promo?:string|null, diskon_persen?:float|null, pin_otorisasi?:string|null, idempotency_key?:string|null}  $data
     */
    public function catat(User $user, array $data): TransaksiPenjualan
    {
        if (! empty($data['idempotency_key'])) {
            $existing = TransaksiPenjualan::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($user, $data) {
            $stok = StokProduk::with('produk', 'cabang')
                ->where('id_produk', $data['id_produk'])
                ->where('id_cabang', $data['id_cabang'])
                ->where('ukuran', $data['ukuran'])
                ->lockForUpdate()
                ->first();

            $tersisa = $stok?->jumlah_stok ?? 0;
            if (! $stok || $tersisa < $data['jumlah']) {
                $nama = $stok?->produk->nama_produk ?? 'produk';
                $cabang = $stok?->cabang->nama_cabang ?? 'cabang terpilih';
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$nama} ukuran {$data['ukuran']} pada {$cabang} tidak mencukupi (tersisa {$tersisa} pcs).",
                ]);
            }

            // Harga ditarik dari master produk (Price Lock, PRD 5.8) — kasir tidak dapat mengubahnya.
            $harga = $stok->produk->harga_jual;
            $bruto = $harga * $data['jumlah'];
            $sekarang = Carbon::now();

            $idPromo = null;
            $diskonPersen = 0.0;
            $statusApprovalDiskon = 'None';
            $diskonApprovedBy = null;

            if (! empty($data['kode_promo'])) {
                $promo = Promo::where('kode_promo', strtoupper(trim($data['kode_promo'])))->first();
                if (! $promo || ! $promo->sedangBerlaku($sekarang)) {
                    throw ValidationException::withMessages([
                        'kode_promo' => 'Kode promo tidak valid atau sudah melewati masa berlaku.',
                    ]);
                }
                $idPromo = $promo->id_promo;
                $diskonPersen = $promo->diskon_persen;
            } elseif (! empty($data['diskon_persen']) && (float) $data['diskon_persen'] > 0) {
                $diskonPersen = (float) $data['diskon_persen'];
                $approver = $this->validasiOtorisasiDiskon($user, $diskonPersen, $data['pin_otorisasi'] ?? null, $data['id_cabang']);
                $statusApprovalDiskon = 'Disetujui';
                $diskonApprovedBy = $approver->id_user;
            }

            $diskonNominal = round($bruto * ($diskonPersen / 100), 2);
            $subtotal = max(0, $bruto - $diskonNominal);
            $online = $data['kanal_penjualan'] !== 'Offline';

            $trx = TransaksiPenjualan::create([
                'no_transaksi' => $this->nomorBerikutnya($sekarang),
                'id_cabang' => $data['id_cabang'],
                'id_user' => $user->id_user,
                'id_pelanggan' => $data['id_pelanggan'] ?? null,
                'tgl_transaksi' => $sekarang,
                'kanal_penjualan' => $data['kanal_penjualan'],
                'id_promo' => $idPromo,
                'diskon_persen' => $diskonPersen,
                'diskon_nominal' => $diskonNominal,
                'total_omset' => $subtotal,
                // Pesanan marketplace menunggu pencairan dana (rekonsiliasi, PRD 5.8).
                'status' => $online ? 'Menunggu' : 'Lunas',
                'status_approval_diskon' => $statusApprovalDiskon,
                'diskon_approved_by' => $diskonApprovedBy,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            DetailPenjualan::create([
                'id_penjualan' => $trx->id_penjualan,
                'id_stok' => $stok->id_stok,
                'qty' => $data['jumlah'],
                'harga_satuan' => $harga,
                'subtotal' => $subtotal,
            ]);

            $stok->update([
                'jumlah_stok' => $tersisa - $data['jumlah'],
                'tgl_terjual_terakhir' => $sekarang->toDateString(),
            ]);

            if (! empty($data['id_pelanggan'])) {
                $poin = (int) floor($subtotal / 10_000);
                if ($poin > 0) {
                    Pelanggan::where('id_pelanggan', $data['id_pelanggan'])->increment('total_poin', $poin);
                }
            }

            if (! $online) {
                KeuanganService::catatPemasukanPenjualan($trx->load('cabang'));
            }

            return $trx;
        });
    }

    /** PRD 5.3.1: Diskon khusus <= 15% butuh otorisasi Supervisor/Owner, > 15% wajib Owner. */
    private function validasiOtorisasiDiskon(User $user, float $persen, ?string $pin, int $idCabang): User
    {
        if ($user->isOwner()) {
            return $user;
        }
        if ($user->isSupervisor() && $persen <= 15) {
            return $user;
        }
        if (! $pin) {
            $butuh = $persen > 15 ? 'Owner' : 'Supervisor Cabang atau Owner';
            throw ValidationException::withMessages([
                'diskon_persen' => "Diskon khusus {$persen}% memerlukan PIN otorisasi {$butuh}.",
            ]);
        }

        $kandidat = $persen > 15
            ? User::where('role', 'Owner')->get()
            : User::where(fn ($q) => $q->where('role', 'Owner')->orWhere(fn ($s) => $s->where('role', 'Supervisor_Cabang')->where('id_cabang', $idCabang)))->get();

        foreach ($kandidat as $approver) {
            if ($approver->pin_otorisasi && Hash::check($pin, $approver->pin_otorisasi)) {
                return $approver;
            }
        }

        throw ValidationException::withMessages([
            'pin_otorisasi' => 'PIN otorisasi tidak valid atau tidak memiliki wewenang untuk besaran diskon ini.',
        ]);
    }

    /** Ajukan permintaan Void/Retur tanpa hard delete (PRD 5.3.2). */
    public function ajukanReturVoid(User $user, TransaksiPenjualan $trx, string $jenis, string $alasan): ReturVoidPenjualan
    {
        return ReturVoidPenjualan::create([
            'id_penjualan' => $trx->id_penjualan,
            'id_user' => $user->id_user,
            'jenis' => $jenis,
            'alasan' => $alasan,
            'status_approval' => 'Menunggu',
        ]);
    }

    /** Approval Void/Retur oleh Supervisor atau Owner -> kembalikan stok jika disetujui (PRD 5.3.2). */
    public function prosesReturVoid(User $actor, ReturVoidPenjualan $retur, bool $setuju): ReturVoidPenjualan
    {
        return DB::transaction(function () use ($actor, $retur, $setuju) {
            $retur = ReturVoidPenjualan::lockForUpdate()->with('penjualan.detail')->findOrFail($retur->id_retur);
            if ($retur->status_approval !== 'Menunggu') {
                throw ValidationException::withMessages(['status' => 'Permintaan retur/void sudah diproses.']);
            }

            if ($setuju) {
                foreach ($retur->penjualan->detail as $detail) {
                    $stok = StokProduk::lockForUpdate()->find($detail->id_stok);
                    if ($stok) {
                        $stok->update(['jumlah_stok' => $stok->jumlah_stok + $detail->qty]);
                    }
                }
            }

            $retur->update([
                'status_approval' => $setuju ? 'Disetujui' : 'Ditolak',
                'approved_by' => $actor->id_user,
                'approved_at' => Carbon::now(),
            ]);

            AuditService::catat($actor, $setuju ? 'APPROVE_RETUR_VOID' : 'REJECT_RETUR_VOID', 'retur_void_penjualan', $retur->id_retur, null, $retur->fresh()->toArray());

            return $retur->fresh();
        });
    }

    public function tandaiLunas(TransaksiPenjualan $trx): void
    {
        DB::transaction(function () use ($trx) {
            $trx = TransaksiPenjualan::lockForUpdate()->findOrFail($trx->id_penjualan);
            if ($trx->status === 'Lunas') {
                return;
            }
            $trx->update(['status' => 'Lunas']);
            KeuanganService::catatPemasukanPenjualan($trx->load('cabang'));
        });
    }

    private function nomorBerikutnya(Carbon $waktu): string
    {
        $awalan = 'TRX-'.$waktu->format('ym').'-';
        $terakhir = TransaksiPenjualan::where('no_transaksi', 'like', $awalan.'%')->max('no_transaksi');
        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $awalan.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
