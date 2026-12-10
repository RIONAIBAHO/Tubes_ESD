<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PresensiKaryawan extends Model
{
    protected $table = 'presensi_karyawan';
    protected $primaryKey = 'id_presensi';

    protected $fillable = ['id_user', 'id_cabang', 'tanggal', 'jam_masuk', 'jam_pulang', 'status_hadir', 'ip_cabang'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'id_cabang', 'id_cabang');
    }
}
