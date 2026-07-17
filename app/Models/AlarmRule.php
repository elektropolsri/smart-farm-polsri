<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AlarmRule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'device_id',
        'name',
        'thresholds',
        'cooldown_seconds',
        'message_template',
        'is_enabled',
    ];

    protected $casts = [
        'thresholds' => 'array',
        'is_enabled' => 'boolean',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
