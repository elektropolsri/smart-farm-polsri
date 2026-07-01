<?php

use App\Models\User;
use App\Models\MqttBroker;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('prevents viewers from managing brokers', function () {
    $user = User::factory()->create();
    $user->assignRole('Viewer');

    $response = $this->actingAs($user)->post('/mqtt-brokers', [
        'name' => 'Test Broker',
        'host' => '127.0.0.1',
        'port' => 1883,
    ]);

    $response->assertStatus(403);
});

it('allows engineers to create brokers', function () {
    $user = User::factory()->create();
    $user->assignRole('Engineer');

    $response = $this->actingAs($user)->post('/mqtt-brokers', [
        'name' => 'Test Broker',
        'host' => '127.0.0.1',
        'port' => 1883,
    ]);

    $response->assertStatus(302);
    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('mqtt_brokers', [
        'name' => 'Test Broker',
        'host' => '127.0.0.1',
        'port' => 1883,
    ]);
});

it('allows engineers to update and delete brokers', function () {
    $user = User::factory()->create();
    $user->assignRole('Engineer');

    $broker = MqttBroker::create([
        'name' => 'Old Broker',
        'host' => 'old.com',
        'port' => 1883,
    ]);

    // Update
    $response = $this->actingAs($user)->put('/mqtt-brokers/' . $broker->id, [
        'name' => 'New Broker',
        'host' => 'new.com',
        'port' => 8883,
        'is_active' => 0,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('mqtt_brokers', [
        'id' => $broker->id,
        'name' => 'New Broker',
        'port' => 8883,
        'is_active' => 0,
    ]);

    // Delete
    $deleteResponse = $this->actingAs($user)->delete('/mqtt-brokers/' . $broker->id);
    $deleteResponse->assertRedirect();
    $this->assertDatabaseMissing('mqtt_brokers', [
        'id' => $broker->id,
    ]);
});
