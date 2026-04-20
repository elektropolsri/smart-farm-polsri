<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
        'cctv_enabled' => 'boolean',
        'cctv_timeout_seconds' => 'integer',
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

    public function latestCapture(): HasOne
    {
        return $this->hasOne(DeviceCapture::class)
            ->latestOfMany('captured_at');
    }

    public function latestSuccessfulCapture(): HasOne
    {
        return $this->hasOne(DeviceCapture::class)
            ->where('status', 'success')
            ->latestOfMany('captured_at');
    }

    public function captures(): HasMany
    {
        return $this->hasMany(DeviceCapture::class);
    }

    public function alarmRule()
    {
        return $this->hasOne(AlarmRule::class);
    }

    public function alarmLogs()
    {
        return $this->hasMany(AlarmLog::class);
    }

    public function hasCctvConfig(): bool
    {
        return $this->cctv_enabled && filled($this->cctv_capture_url) && filled($this->cctv_source_type);
    }
}
