<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Device extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'node_id',
        'name',
        'value_path',
        'unit',
        'notes',
        'value_formula',
        'display_decimals',
        'modbus_register_address',
        'modbus_register_type',
        'modbus_data_type',
        'modbus_byte_order',
        'modbus_scale',
        'is_active',
    ];

    protected $casts = [
        'modbus_register_address' => 'integer',
        'modbus_scale' => 'float',
        'display_decimals' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => "This device has been {$eventName}");
    }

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
