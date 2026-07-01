<?php

use App\Models\User;
use App\Models\Node;
use App\Models\Device;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('prevents viewers from creating devices', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('Viewer');

    $response = $this->actingAs($viewer)->post('/devices', [
        'name' => 'Sensor Viewer',
        'type' => 'Sensor',
    ]);
    
    $response->assertStatus(403);
});

it('allows engineers to create devices', function () {
    $engineer = User::factory()->create();
    $engineer->assignRole('Engineer');
    
    $area = \App\Models\Area::create(['name' => 'Test Area']);
    $node = Node::create([
        'name' => 'Test Node', 
        'area_id' => $area->id, 
        'protocol_type' => 'MQTT', 
        'mqtt_topic' => 'test/node'
    ]);

    $response = $this->actingAs($engineer)->post('/devices', [
        'name' => 'New Sensor',
        'node_id' => $node->id,
        'type' => 'Sensor',
        'unit' => 'Celsius',
        'pin_or_address' => 'A1'
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('devices', ['name' => 'New Sensor']);
    
    $device = \App\Models\Device::where('name', 'New Sensor')->first();

    // Update Device
    $updateResponse = $this->actingAs($engineer)->put('/devices/' . $device->id, [
        'name' => 'Updated Sensor',
        'node_id' => $node->id,
        'unit' => 'Fahrenheit',
    ]);
    
    $updateResponse->assertRedirect();
    $updateResponse->assertSessionHasNoErrors();
    $this->assertDatabaseHas('devices', ['id' => $device->id, 'name' => 'Updated Sensor']);

    // Delete Device
    $deleteResponse = $this->actingAs($engineer)->delete('/devices/' . $device->id);
    $deleteResponse->assertRedirect();
    $this->assertSoftDeleted('devices', ['id' => $device->id]);
});
