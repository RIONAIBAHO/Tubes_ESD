<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPenjualan extends Model
{
    protected $table = 'detail_penjualan';
    protected $primaryKey = 'id_detail_jual';
    protected $fillable = ['id_penjualan', 'id_stok', 'qty', 'harga_satuan', 'subtotal'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'harga_satuan' => 'float', 'subtotal' => 'float'];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiPenjualan::class, 'id_penjualan', 'id_penjualan');
    }

    public function stok(): BelongsTo
    {
        return $this->belongsTo(StokProduk::class, 'id_stok', 'id_stok');
    }
}
