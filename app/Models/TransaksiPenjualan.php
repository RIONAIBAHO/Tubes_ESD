<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransaksiPenjualan extends Model
{
    public const KANAL = [
        'Offline' => 'Toko langsung',
        'Facebook' => 'Facebook',
        'Instagram' => 'Instagram',
        'TikTok' => 'TikTok',
        'Shopee' => 'Shopee',
        'Tokopedia' => 'Tokopedia',
    ];

    protected $table = 'transaksi_penjualan';
    protected $primaryKey = 'id_penjualan';
    protected $fillable = ['no_transaksi', 'id_cabang', 'id_user', 'tgl_transaksi', 'kanal_penjualan', 'total_omset', 'status'];

    protected function casts(): array
    {
        return ['tgl_transaksi' => 'datetime', 'total_omset' => 'float'];
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'id_cabang', 'id_cabang');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'id_penjualan', 'id_penjualan');
    }

    public function labelKanal(): string
    {
        return self::KANAL[$this->kanal_penjualan] ?? $this->kanal_penjualan;
    }
}
