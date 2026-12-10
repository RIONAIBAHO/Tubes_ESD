<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PembelianStok extends Model
{
    protected $table = 'pembelian_stok';
    protected $primaryKey = 'id_pembelian';
    protected $fillable = [
        'id_supplier', 'id_cabang', 'tgl_pembelian', 'total_bayar',
        'bukti_transfer', 'status_approval', 'verified_by', 'approved_by',
    ];

    protected function casts(): array
    {
        return ['tgl_pembelian' => 'date', 'total_bayar' => 'float'];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPembelian::class, 'id_pembelian', 'id_pembelian');
    }
}
