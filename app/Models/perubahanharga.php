<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerubahanHarga extends Model
{
    protected $table = 'perubahan_hargas';

    protected $fillable = [
        'aksi', 'pasar', 'tanggal', 'kategori', 'nama', 'satuan',
        'harga_lama', 'harga_baru', 'catatan', 'user_id',
    ];

    protected $casts = ['tanggal' => 'date:Y-m-d'];
}