<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Node extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'area_id',
        'name',
        'mqtt_topic',
        'filter_key',
        'filter_value',
        'latitude',
        'longitude',
        'is_active',
        'cctv_enabled',
        'cctv_source_type',
        'cctv_capture_url',
        'cctv_auth_type',
        'cctv_username',
        'cctv_password_or_token',
        'cctv_timeout_seconds',
        'cctv_notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'cctv_enabled' => 'boolean',
        'cctv_timeout_seconds' => 'integer',
    ];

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

    public function devices(): HasMany
    {
        // Hubungan ke Sensor-sensor yang ada di dalam Node ini.
        return $this->hasMany(Device::class);
    }

    public function captures(): HasMany
    {
        return $this->hasMany(NodeCapture::class);
    }

    public function latestSuccessfulCapture(): HasOne
    {
        return $this->hasOne(NodeCapture::class)
            ->where('status', 'success')
            ->latestOfMany('captured_at');
    }

    public function hasCctvConfig(): bool
    {
        return $this->cctv_enabled && filled($this->cctv_capture_url) && filled($this->cctv_source_type);
    }
}
