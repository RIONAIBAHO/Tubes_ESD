<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokProduk extends Model
{
    /** Ambang dead stock dalam hari (PRD TE-01 / SE-01). */
    public const AMBANG_DEAD_STOCK = 90;

    protected $table = 'stok_produk';
    protected $primaryKey = 'id_stok';
    protected $fillable = ['id_produk', 'id_cabang', 'ukuran', 'jumlah_stok', 'tgl_masuk_terakhir', 'tgl_terjual_terakhir'];

    protected function casts(): array
    {
        return [
            'jumlah_stok' => 'integer',
            'tgl_masuk_terakhir' => 'date',
            'tgl_terjual_terakhir' => 'date',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'id_produk', 'id_produk');
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'id_cabang', 'id_cabang');
    }

    /** PRD 5.1: selisih_hari = hari ini - COALESCE(tgl_terjual_terakhir, tgl_masuk_terakhir). */
    public function umurHari(): int
    {
        $acuan = ($this->tgl_terjual_terakhir ?? $this->tgl_masuk_terakhir)->copy()->startOfDay();

        return max(0, intdiv(Carbon::today()->timestamp - $acuan->timestamp, 86400));
    }

    public function isDeadStock(): bool
    {
        return $this->jumlah_stok > 0 && $this->umurHari() >= self::AMBANG_DEAD_STOCK;
    }
}
