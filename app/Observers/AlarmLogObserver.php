<?php

namespace App\Observers;

use App\Jobs\SendAlarmPushNotification;
use App\Models\AlarmLog;

class AlarmLogObserver
{
    /**
     * Handle the AlarmLog "created" event.
     * Dispatches a queued FCM push notification to all registered devices.
     */
    public function created(AlarmLog $alarmLog): void
    {
        SendAlarmPushNotification::dispatch($alarmLog->id);
    }
}
