<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseParameter extends Model
{
    protected $table = 'case_parameters';

    protected $fillable = [
        'engineering_case_id',
        'device_id',
        'device_name',
        'parameter',
        'operator',
        'threshold_value',
        'actual_value',
        'unit',
        'condition',
        'sensor_synced_at',
    ];

    protected $casts = [
        'threshold_value' => 'decimal:4',
        'actual_value' => 'decimal:4',
        'sensor_synced_at' => 'datetime',
    ];

    public function engineeringCase(): BelongsTo
    {
        return $this->belongsTo(EngineeringCase::class, 'engineering_case_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id');
    }
}
