<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';
    protected $primaryKey = 'id_user';

    protected $fillable = ['id_cabang', 'nama_lengkap', 'username', 'password', 'role'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'id_cabang', 'id_cabang');
    }

    public function isOwner(): bool
    {
        return $this->role === 'Owner';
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
        return $this->isOwner() ? 'Pemilik Usaha' : 'Admin · '.($this->cabang->nama_cabang ?? 'Cabang');
    }
}
