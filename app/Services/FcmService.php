<?php

namespace App\Services;

use App\Models\FcmToken;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\CloudMessage;

class FcmService
{
    public function __construct(private Messaging $messaging)
    {
    }

    /**
     * Send a push notification to ALL registered devices (broadcast).
     * Used for alarm notifications — all operators should see sensor alerts.
     *
     * Uses data-only payload (no notification object) to prevent Android
     * from auto-displaying a duplicate notification. The mobile app's
     * Notifee library is fully responsible for rendering across all states.
     */
    public function sendToAllDevices(string $title, string $body, array $data = []): array
    {
        // Only fetch FCM tokens of users who have the receive-alarm-push permission
        $tokens = FcmToken::whereHas('user', function ($query) {
            $query->permission('receive-alarm-push');
        })->pluck('fcm_token')->unique()->values()->all();

        if (empty($tokens)) {
            Log::info('FcmService: No registered FCM tokens found, skipping push.');
            return [
                'success'        => 0,
                'failure'        => 0,
                'deleted_tokens' => 0,
            ];
        }

        Log::info("FcmService: Sending alarm push to " . count($tokens) . " device(s)", ['title' => $title]);

        // Data-only payload — Notifee handles rendering on mobile
        $payload = array_merge([
            'title' => $title,
            'body'  => $body,
        ], $data);

        $message = CloudMessage::new()
            ->withData(array_map('strval', $payload))
            ->withAndroidConfig(AndroidConfig::fromArray([
                'priority' => 'high',
            ]));

        $report = $this->messaging->sendMulticast($message, $tokens);

        // Cleanup stale/invalid tokens automatically
        $invalidTokens = array_merge($report->invalidTokens(), $report->unknownTokens());

        if (!empty($invalidTokens)) {
            FcmToken::whereIn('fcm_token', $invalidTokens)->delete();
            Log::info('FcmService: Cleaned up ' . count($invalidTokens) . ' stale FCM token(s).');
        }

        $results = [
            'success'        => $report->successes()->count(),
            'failure'        => $report->failures()->count(),
            'deleted_tokens' => count($invalidTokens),
        ];

        Log::info('FcmService: Push result', $results);

        return $results;
    }
}
