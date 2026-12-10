<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KeuanganOperasional extends Model
{
    protected $table = 'keuangan_operasional';
    protected $primaryKey = 'id_keuangan';
    protected $fillable = ['id_cabang', 'tgl_catat', 'jenis_arus', 'kategori_kas', 'sub_kategori', 'nominal', 'keterangan', 'status'];

    protected function casts(): array
    {
        return ['tgl_catat' => 'date', 'nominal' => 'float'];
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'id_cabang', 'id_cabang');
    }

    /** Pos pengeluaran untuk rincian: Pembelian stok / Gaji / Sewa / Pemasaran. */
    public function posPengeluaran(): string
    {
        if ($this->kategori_kas === 'Pembelian_Stok') {
            return 'Pembelian stok';
        }

        return $this->sub_kategori ?: 'Operasional lainnya';
    }
}
