<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FarmerActivity extends Model
{
    protected $table = 'farmer_activities';

    protected $fillable = [
        'tanggal_aktivitas',
        'jenis_aktivitas',
        'durasi_pekerjaan',
        'jumlah_pekerja',
        'alat',
        'pupuk',
        'jumlah_pupuk',
        'aktivitas_lainnya',
        'catatan',
        'foto',
    ];

    protected $casts = [
        'jenis_aktivitas' => 'array',
        'tanggal_aktivitas' => 'date',
        'durasi_pekerjaan' => 'decimal:2',
        'jumlah_pekerja' => 'integer',
        'jumlah_pupuk' => 'decimal:2',
    ];
}
