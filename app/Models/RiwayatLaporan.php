<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatLaporan extends Model
{
    protected $table = 'riwayat_laporan';
    protected $primaryKey = 'id_laporan';
    protected $fillable = ['id_user', 'jenis', 'nama_laporan', 'periode_awal', 'periode_akhir', 'id_cabang', 'format'];

    protected function casts(): array
    {
        return ['periode_awal' => 'date', 'periode_akhir' => 'date'];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
