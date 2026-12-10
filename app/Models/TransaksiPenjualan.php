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
    protected $fillable = [
        'no_transaksi', 'id_cabang', 'id_user', 'id_pelanggan', 'tgl_transaksi',
        'kanal_penjualan', 'id_promo', 'diskon_persen', 'diskon_nominal',
        'total_omset', 'status', 'status_approval_diskon', 'diskon_approved_by', 'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'tgl_transaksi' => 'datetime',
            'total_omset' => 'float',
            'diskon_persen' => 'float',
            'diskon_nominal' => 'float',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class, 'id_promo', 'id_promo');
    }

    public function returVoid(): HasMany
    {
        return $this->hasMany(ReturVoidPenjualan::class, 'id_penjualan', 'id_penjualan');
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
