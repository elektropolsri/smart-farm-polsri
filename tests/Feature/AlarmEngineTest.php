<?php

use App\Models\User;
use App\Models\Device;
use App\Models\AlarmRule;
use App\Models\AlarmLog;
use Illuminate\Support\Facades\Config;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('prevents viewers from managing alarm rules', function () {
    $user = User::factory()->create();
    $user->assignRole('Viewer');

    $response = $this->actingAs($user)->post('/alarm-rules', [
        'device_id' => 1,
        'thresholds' => []
    ]);
    
    $response->assertStatus(403);
});

it('validates threshold rules for engineers', function () {
    $user = User::factory()->create();
    $user->assignRole('Engineer');
    
    // Create a device using factory. 
    // Note: Device factory might require area and node, but typically factory handles it.
    // If not, we will see it fail and fix it.
    $area = \App\Models\Area::create(['name' => 'Test Area']);
    $node = \App\Models\Node::create([
        'name' => 'Test Node', 
        'area_id' => $area->id, 
        'protocol_type' => 'MQTT', 
        'mqtt_topic' => 'test/node'
    ]);
    $device = Device::create([
        'name' => 'Test Device',
        'node_id' => $node->id,
        'type' => 'Sensor',
        'pin_or_address' => '0'
    ]);

    $response = $this->actingAs($user)->post('/alarm-rules', [
        'device_id' => $device->id,
        'name' => 'Temperature Rule',
        'cooldown_seconds' => 60,
        'thresholds' => [
            [
                'operator' => '>',
                'value' => '30',
                'label' => 'HIGH',
                'color' => '#ff0000'
            ]
        ]
    ]);
    
    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('alarm_rules', ['device_id' => $device->id]);
    
    $rule = \App\Models\AlarmRule::where('device_id', $device->id)->first();

    // Update Rule
    $updateResponse = $this->actingAs($user)->put('/alarm-rules/' . $rule->id, [
        'device_id' => $device->id,
        'name' => 'Updated Rule',
        'cooldown_seconds' => 120,
        'thresholds' => [
            [
                'operator' => '<',
                'value' => '10',
                'label' => 'LOW',
                'color' => '#0000ff'
            ]
        ]
    ]);
    
    $updateResponse->assertRedirect();
    $updateResponse->assertSessionHasNoErrors();
    $this->assertDatabaseHas('alarm_rules', ['id' => $rule->id, 'name' => 'Updated Rule']);

    // Delete Rule
    $deleteResponse = $this->actingAs($user)->delete('/alarm-rules/' . $rule->id);
    $deleteResponse->assertRedirect();
    $this->assertSoftDeleted('alarm_rules', ['id' => $rule->id]);
});

it('blocks internal api if api key is missing', function () {
    $response = $this->postJson('/api/alarm-logs', [
        'device_id' => 1,
        'alarm_level' => 'HIGH',
        'value' => 35
    ]);
    
    $response->assertStatus(401);
    $response->assertJson(['error' => 'Unauthorized access']);
});

it('allows internal api to store log if api key is correct', function () {
    $area = \App\Models\Area::create(['name' => 'Test Area']);
    $node = \App\Models\Node::create([
        'name' => 'Test Node', 
        'area_id' => $area->id, 
        'protocol_type' => 'MQTT', 
        'mqtt_topic' => 'test/node'
    ]);
    $device = Device::create([
        'name' => 'Test Device',
        'node_id' => $node->id,
        'type' => 'Sensor',
        'pin_or_address' => '0'
    ]);
    Config::set('services.mqtt.api_key', 'test-api-key');
    
    $response = $this->postJson('/api/alarm-logs', [
        'device_id' => $device->id,
        'alarm_level' => 'HIGH',
        'value' => 35
    ], [
        'X-API-Key' => 'test-api-key'
    ]);
    
    // In AlarmController storeLog, it returns a 201 Created or 200 OK.
    // Models create returns the object, usually 201 in REST, but Laravel defaults to 201 for Resource, and 200/201 depending.
    // So let's assert successful (2xx).
    $response->assertSuccessful();
    $this->assertDatabaseHas('alarm_logs', ['alarm_level' => 'HIGH', 'device_id' => $device->id]);
});
