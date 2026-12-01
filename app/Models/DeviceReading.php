<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceReading extends Model
{
    protected $fillable = [
        'device_id',
        'value',
        'raw_timestamp',
        'received_at',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'raw_timestamp' => 'integer',
        'received_at' => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }
}
