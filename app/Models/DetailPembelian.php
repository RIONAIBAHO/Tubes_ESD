<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPembelian extends Model
{
    protected $table = 'detail_pembelian';
    protected $primaryKey = 'id_detail_beli';
    protected $fillable = ['id_pembelian', 'id_stok', 'qty', 'harga_satuan'];
}
