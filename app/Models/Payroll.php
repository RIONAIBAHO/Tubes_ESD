<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payroll extends Model
{
    protected $table = 'payroll';
    protected $primaryKey = 'id_payroll';

    protected $fillable = [
        'id_user', 'periode_bulan', 'gaji_pokok', 'tunjangan_lembur',
        'komisi_penjualan', 'total_gaji', 'status', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'gaji_pokok' => 'float',
            'tunjangan_lembur' => 'float',
            'komisi_penjualan' => 'float',
            'total_gaji' => 'float',
            'approved_at' => 'datetime',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
