<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $table = 'promo';
    protected $primaryKey = 'id_promo';

    protected $fillable = ['kode_promo', 'nama_promo', 'diskon_persen', 'tgl_mulai', 'tgl_selesai', 'aktif'];

    protected function casts(): array
    {
        return [
            'diskon_persen' => 'float',
            'tgl_mulai' => 'date',
            'tgl_selesai' => 'date',
            'aktif' => 'boolean',
        ];
    }

    public function sedangBerlaku(?Carbon $tanggal = null): bool
    {
        $hari = ($tanggal ?? Carbon::today())->startOfDay();

        return $this->aktif
            && $this->tgl_mulai->startOfDay()->lte($hari)
            && $this->tgl_selesai->endOfDay()->gte($hari);
    }
}
