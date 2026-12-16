<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FarmerData extends Model
{
    protected $table = 'farmer_data';

    protected $fillable = [
        'tanggal_pengisian',
        'jenis_tanaman',
        'varietas',
        'luas_lahan',
        'umur_tanaman',
        'jumlah_pohon',
        'lokasi_lahan',
        'jenis_aktivitas',
        'catatan_aktivitas',
    ];

    protected $casts = [
        'tanggal_pengisian' => 'date',
        'luas_lahan' => 'decimal:2',
        'umur_tanaman' => 'integer',
        'jumlah_pohon' => 'integer',
    ];
}
