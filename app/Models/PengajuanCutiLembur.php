<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanCutiLembur extends Model
{
    protected $table = 'pengajuan_cuti_lembur';
    protected $primaryKey = 'id_pengajuan';

    protected $fillable = [
        'id_user', 'verified_by', 'approved_by', 'jenis',
        'tgl_mulai', 'durasi', 'alasan', 'status_approval',
    ];

    protected function casts(): array
    {
        return [
            'tgl_mulai' => 'date',
            'durasi' => 'integer',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by', 'id_user');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'id_user');
    }
}
