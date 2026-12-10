<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturVoidPenjualan extends Model
{
    protected $table = 'retur_void_penjualan';
    protected $primaryKey = 'id_retur';

    protected $fillable = ['id_penjualan', 'id_user', 'jenis', 'alasan', 'status_approval', 'approved_by', 'approved_at'];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(TransaksiPenjualan::class, 'id_penjualan', 'id_penjualan');
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'id_user');
    }
}
