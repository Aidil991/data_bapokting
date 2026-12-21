<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengamatan extends Model
{
    protected $fillable = ['tanggal', 'pasar', 'alamat'];
    protected $casts = ['tanggal' => 'date:Y-m-d'];
}