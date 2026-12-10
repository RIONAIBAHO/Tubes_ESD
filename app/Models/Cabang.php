<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cabang extends Model
{
    protected $table = 'cabang';
    protected $primaryKey = 'id_cabang';
    protected $fillable = ['nama_cabang', 'tipe_kanal', 'alamat', 'no_telepon', 'is_pusat'];

    protected function casts(): array
    {
        return ['is_pusat' => 'boolean'];
    }

    /** Cabang toko (tanpa gudang pusat). */
    public function scopeToko($q)
    {
        return $q->where('is_pusat', false);
    }
}
