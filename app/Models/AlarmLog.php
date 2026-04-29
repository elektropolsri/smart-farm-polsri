<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlarmLog extends Model
{
    protected $fillable = [
        'device_id',
        'alarm_level',
        'value',
        'message',
        'acknowledged_at',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'acknowledged_at' => 'datetime',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
