<?php

use App\Models\User;
use App\Models\FcmToken;
use App\Services\FcmService;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\MulticastSendReport;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('only sends push notifications to users with receive-alarm-push permission', function () {
    // 1. Create Engineer (has permission)
    $engineer = User::factory()->create();
    $engineer->assignRole('Engineer');
    FcmToken::create([
        'user_id' => $engineer->id,
        'fcm_token' => 'token-engineer',
        'platform' => 'android'
    ]);

    // 2. Create Viewer (does not have permission)
    $viewer = User::factory()->create();
    $viewer->assignRole('Viewer');
    FcmToken::create([
        'user_id' => $viewer->id,
        'fcm_token' => 'token-viewer',
        'platform' => 'android'
    ]);

    // 3. Mock Messaging
    $messagingMock = Mockery::mock(Messaging::class);
    
    // Expect sendMulticast to be called ONLY with 'token-engineer'
    $messagingMock->shouldReceive('sendMulticast')
        ->once()
        ->withArgs(function ($message, $tokens) {
            return count($tokens) === 1 && in_array('token-engineer', $tokens);
        })
        ->andReturn(MulticastSendReport::withItems([]));

    // 4. Inject Mock and Test
    $fcmService = new FcmService($messagingMock);
    $result = $fcmService->sendToAllDevices('Alarm Title', 'Alarm Body');
    
    expect($result['success'])->toBe(0); // Dummy report has 0 successes
});
