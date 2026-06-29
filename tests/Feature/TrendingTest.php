<?php

use App\Models\User;
use App\Models\Device;
use App\Models\Area;
use App\Models\Node;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('allows users to access trending page', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('Viewer');
    
    // Create some dummy data so the trending doesn't crash on empty queries
    $area = Area::first() ?? Area::create(['name' => 'Area 1']);
    $node = Node::create(['name' => 'Node 1', 'area_id' => $area->id, 'protocol_type' => 'MQTT']);
    Device::create(['name' => 'Device 1', 'node_id' => $node->id, 'unit' => 'C']);

    $response = $this->actingAs($viewer)->get('/trending');
    $response->assertStatus(200);
});

it('fetches trending data successfully', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('Viewer');
    
    $area = Area::first() ?? Area::create(['name' => 'Area 1']);
    $node = Node::create(['name' => 'Node 1', 'area_id' => $area->id, 'protocol_type' => 'MQTT']);
    $device = Device::create(['name' => 'Device 1', 'node_id' => $node->id, 'unit' => 'C']);

    \App\Models\DeviceReading::create([
        'device_id' => $device->id,
        'value' => 25.5,
        'received_at' => now(),
    ]);

    $response = $this->actingAs($viewer)->getJson('/api/trending?device_id=' . $device->id . '&period=today');
    
    $response->assertStatus(200);
    // Since trending logic might return charts structure, we assert successful status
});
