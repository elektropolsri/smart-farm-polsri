<?php

namespace App\Jobs;

use App\Models\AlarmLog;
use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendAlarmPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        public int $alarmLogId
    ) {
    }

    public function handle(FcmService $fcmService): void
    {
        $log = AlarmLog::with('device')->find($this->alarmLogId);

        if (!$log || !$log->device) {
            Log::warning("SendAlarmPushNotification: AlarmLog #{$this->alarmLogId} not found or device missing, skipping.");
            return;
        }

        $title = "⚠️ {$log->alarm_level} — {$log->device->name}";
        $body  = $log->message ?? "{$log->device->name}: {$log->value} {$log->device->unit}";

        $fcmService->sendToAllDevices($title, $body, [
            'type'        => 'alarm',
            'device_id'   => (string) $log->device_id,
            'alarm_level' => $log->alarm_level,
            'value'       => (string) $log->value,
        ]);
    }
}
