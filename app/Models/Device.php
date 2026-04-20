<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Device extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'node_id',
        'name',
        'value_path',
        'type',
        'unit',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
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

    public function alarmRule()
    {
        return $this->hasOne(AlarmRule::class);
    }

    public function alarmLogs()
    {
        return $this->hasMany(AlarmLog::class);
    }
}
