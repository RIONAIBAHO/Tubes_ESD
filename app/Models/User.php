<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';
    protected $primaryKey = 'id_user';

    protected $fillable = [
        'id_cabang', 'nama_lengkap', 'username', 'password', 'role',
        'pin_otorisasi', 'gaji_pokok', 'no_rekening_gaji', 'alamat_domisili',
    ];
    protected $hidden = ['password', 'remember_token', 'pin_otorisasi', 'no_rekening_gaji', 'alamat_domisili', 'gaji_pokok'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'pin_otorisasi' => 'hashed',
            'gaji_pokok' => 'float',
            'no_rekening_gaji' => 'encrypted',
            'alamat_domisili' => 'encrypted',
        ];
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'id_cabang', 'id_cabang');
    }

    public function isOwner(): bool
    {
        return $this->role === 'Owner';
    }

    public function isSupervisor(): bool
    {
        return $this->role === 'Supervisor_Cabang';
    }

    public function isAdminCabang(): bool
    {
        return $this->role === 'Admin_Cabang';
    }

    public function inisial(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama_lengkap));
        $huruf = '';
        foreach (array_slice($kata, 0, 2) as $k) {
            $huruf .= mb_strtoupper(mb_substr($k, 0, 1));
        }

        return $huruf;
    }

    public function labelPeran(): string
    {
        if ($this->isOwner()) {
            return 'Pemilik Usaha';
        }
        $cabang = $this->cabang->nama_cabang ?? 'Cabang';

        return $this->isSupervisor() ? 'Supervisor · '.$cabang : 'Admin · '.$cabang;
    }
}
