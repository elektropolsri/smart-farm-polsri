<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Device extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'area_id',
        'name',
        'is_active',
        'mqtt_topic',
        'value_path',
        'type',
        'unit',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function deviceReadings()
    {
        return $this->hasMany(DeviceReading::class);
    }

    /**
     * Relasi ke reading terakhir berdasarkan received_at.
     * Digunakan oleh API mobile untuk mengambil snapshot terkini setiap device.
     */
    public function latestReading()
    {
        return $this->hasOne(DeviceReading::class)
            ->latestOfMany('received_at');
    }
}
