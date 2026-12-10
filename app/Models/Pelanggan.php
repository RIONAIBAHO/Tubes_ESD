<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';
    protected $primaryKey = 'id_pelanggan';

    protected $fillable = [
        'nama_pelanggan', 'no_wa', 'tipe_pembeli', 'kanal_asal',
        'username_marketplace', 'total_poin', 'last_broadcast_at',
    ];

    protected function casts(): array
    {
        return [
            'total_poin' => 'integer',
            'last_broadcast_at' => 'datetime',
        ];
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(TransaksiPenjualan::class, 'id_pelanggan', 'id_pelanggan');
    }

    /** Normalisasi nomor WhatsApp ke format standar +62 (PRD 5.5). */
    public static function normalisasiWa(string $nomor): string
    {
        $bersih = preg_replace('/[^0-9+]/', '', trim($nomor));
        if (str_starts_with($bersih, '0')) {
            return '+62'.substr($bersih, 1);
        }
        if (str_starts_with($bersih, '62')) {
            return '+'.$bersih;
        }

        return str_starts_with($bersih, '+62') ? $bersih : '+62'.ltrim($bersih, '+');
    }
}
