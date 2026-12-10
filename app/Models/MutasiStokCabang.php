<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiStokCabang extends Model
{
    protected $table = 'mutasi_stok_cabang';
    protected $primaryKey = 'id_mutasi';

    protected $fillable = [
        'no_surat_jalan', 'id_produk', 'ukuran', 'id_cabang_asal', 'id_cabang_tujuan',
        'qty', 'status', 'created_by', 'received_by', 'received_at',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'received_at' => 'datetime',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'id_produk', 'id_produk');
    }

    public function cabangAsal(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'id_cabang_asal', 'id_cabang');
    }

    public function cabangTujuan(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'id_cabang_tujuan', 'id_cabang');
    }
}
