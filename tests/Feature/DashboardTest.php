<?php

use App\Models\User;
use App\Models\Device;
use App\Models\Area;
use App\Models\Node;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('allows viewers to access dashboard', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('Viewer');
    
    // Create some dummy data so the dashboard doesn't crash on empty queries
    $area = Area::first() ?? Area::create(['name' => 'Area 1']);
    $node = Node::create(['name' => 'Node 1', 'area_id' => $area->id, 'protocol_type' => 'MQTT']);
    Device::create(['name' => 'Device 1', 'node_id' => $node->id, 'unit' => 'C']);

    $response = $this->actingAs($viewer)->get('/dashboard');
    $response->assertStatus(200);
});

it('redirects unauthenticated users to login from dashboard', function () {
    $response = $this->get('/dashboard');
    $response->assertRedirect(route('login'));
});
