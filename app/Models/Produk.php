<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    protected $table = 'produk';
    protected $primaryKey = 'id_produk';
    protected $fillable = ['id_kategori', 'kode_produk', 'nama_produk', 'warna', 'harga_beli', 'harga_jual', 'batas_minimum', 'foto'];

    protected function casts(): array
    {
        return ['harga_beli' => 'float', 'harga_jual' => 'float', 'batas_minimum' => 'integer'];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriBarang::class, 'id_kategori', 'id_kategori');
    }

    public function stok(): HasMany
    {
        return $this->hasMany(StokProduk::class, 'id_produk', 'id_produk');
    }

    public function inisial(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama_produk));
        $huruf = '';
        foreach (array_slice($kata, 0, 2) as $k) {
            $huruf .= mb_strtoupper(mb_substr($k, 0, 1));
        }

        return $huruf;
    }

    /** URL foto produk bila ada (public/images/produk/...), selain itu null -> tampil inisial. */
    public function fotoUrl(): ?string
    {
        if (! $this->foto) {
            return null;
        }

        return asset('images/produk/'.$this->foto);
    }
}
