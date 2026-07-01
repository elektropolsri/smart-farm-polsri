<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Node extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'area_id',
        'mqtt_broker_id',
        'name',
        'protocol_type',
        'mqtt_topic',
        'filter_key',
        'filter_value',
        'modbus_ip',
        'modbus_port',
        'modbus_unit_id',
        'modbus_polling_interval',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'modbus_port' => 'integer',
        'modbus_unit_id' => 'integer',
        'modbus_polling_interval' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn(string $eventName) => "This node has been {$eventName}");
    }

    protected static function booted()
    {
        static::deleting(function ($node) {
            // Jika node dihapus (soft delete), hapus juga semua device di dalamnya
            if (! $node->isForceDeleting()) {
                foreach ($node->devices as $device) {
                    $device->delete();
                }
            }
        });
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function mqttBroker(): BelongsTo
    {
        return $this->belongsTo(MqttBroker::class);
    }

    public function devices(): HasMany
    {
        // Hubungan ke Sensor-sensor yang ada di dalam Node ini.
        return $this->hasMany(Device::class);
    }
}
