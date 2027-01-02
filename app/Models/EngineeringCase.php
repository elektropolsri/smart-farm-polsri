<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EngineeringCase extends Model
{
    protected $table = 'engineering_cases';

    protected $fillable = [
        'case_code',
        'node_id',
        'sensor_source_name',
        'sensor_synced_at',
        'crop',
        'variety',
        'growth_stage',
        'location',
        'case_date',
        'status',
        'temperature',
        'humidity',
        'soil_moisture',
        'ph',
        'ec',
        'nitrogen',
        'phosphorus',
        'potassium',
        'salinity',
        'problem',
        'action',
        'result',
        'description',
        'recommendation',
        'feedback',
        'performance',
        'photo',
    ];

    protected $casts = [
        'case_date' => 'date',
        'sensor_synced_at' => 'datetime',
        'temperature' => 'decimal:2',
        'humidity' => 'decimal:2',
        'soil_moisture' => 'decimal:2',
        'ph' => 'decimal:2',
        'ec' => 'decimal:2',
        'nitrogen' => 'decimal:2',
        'phosphorus' => 'decimal:2',
        'potassium' => 'decimal:2',
        'salinity' => 'decimal:2',
        'performance' => 'decimal:2',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'node_id');
    }

    public function parameters(): HasMany
    {
        return $this->hasMany(CaseParameter::class, 'engineering_case_id')->orderBy('id');
    }
}
