<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $fillable = [
        'pengamatan_id', 'kategori', 'nama', 'satuan',
        'harga_kemarin', 'harga_hari', 'keterangan', 'status','gambar'
    ];
}