<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpname extends Model
{
    protected $table = 'stock_opname';
    protected $primaryKey = 'id_opname';

    protected $fillable = [
        'id_stok', 'id_user', 'stok_sistem', 'stok_fisik', 'selisih',
        'alasan', 'status_approval', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'stok_sistem' => 'integer',
            'stok_fisik' => 'integer',
            'selisih' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function stok(): BelongsTo
    {
        return $this->belongsTo(StokProduk::class, 'id_stok', 'id_stok');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
