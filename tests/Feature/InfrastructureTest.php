<?php

use App\Models\User;
use App\Models\Area;
use App\Models\Node;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('prevents viewers from creating nodes', function () {
    $user = User::factory()->create();
    $user->assignRole('Viewer');
    
    $area = Area::create(['name' => 'Test Area']);

    $response = $this->actingAs($user)->post('/nodes', [
        'name' => 'Test Node',
        'area_id' => $area->id,
        'protocol_type' => 'MQTT',
    ]);
    
    $response->assertStatus(403);
});

it('allows engineers to create nodes', function () {
    $user = User::factory()->create();
    $user->assignRole('Engineer');
    
    $area = Area::create(['name' => 'Test Area']);

    $response = $this->actingAs($user)->post('/nodes', [
        'name' => 'Test Node',
        'area_id' => $area->id,
        'protocol_type' => 'MQTT',
        'mqtt_topic' => 'test/topic',
    ]);
    
    // Check if the node was created (could be redirect if validation passes)
    // If validation fails due to missing fields, it might be 302 with errors, but it won't be 403
    $response->assertStatus(302);
    $response->assertSessionHasNoErrors();
    
    $this->assertDatabaseHas('nodes', ['name' => 'Test Node']);
});

it('allows engineers to update and delete nodes', function () {
    $user = \App\Models\User::factory()->create();
    $user->assignRole('Engineer');
    
    $area = \App\Models\Area::first() ?? \App\Models\Area::create(['name' => 'Test Area']);
    $node = \App\Models\Node::create([
        'name' => 'Test Node', 
        'area_id' => $area->id, 
        'protocol_type' => 'MQTT', 
        'mqtt_topic' => 'test/node'
    ]);

    // Update Node
    $response = $this->actingAs($user)->put('/nodes/' . $node->id, [
        'name' => 'Updated Node',
        'area_id' => $area->id,
        'protocol_type' => 'MQTT',
        'mqtt_topic' => 'test/node/updated'
    ]);
    
    $response->assertRedirect();
    $this->assertDatabaseHas('nodes', ['id' => $node->id, 'name' => 'Updated Node']);

    // Delete Node
    $deleteResponse = $this->actingAs($user)->delete('/nodes/' . $node->id);
    $deleteResponse->assertRedirect();
    $this->assertSoftDeleted('nodes', ['id' => $node->id]);
});

it('prevents operators from managing areas', function () {
    $user = User::factory()->create();
    $user->assignRole('Operator'); // Operator does NOT have manage-areas

    $response = $this->actingAs($user)->post('/areas', [
        'name' => 'New Area'
    ]);
    
    $response->assertStatus(403);
});

it('allows super admins to manage areas', function () {
    $admin = \App\Models\User::factory()->create();
    $admin->assignRole('Super Admin');

    // Create Area
    $response = $this->actingAs($admin)->post('/areas', [
        'name' => 'Brand New Area'
    ]);
    $response->assertRedirect();
    $this->assertDatabaseHas('areas', ['name' => 'Brand New Area']);

    $area = \App\Models\Area::where('name', 'Brand New Area')->first();

    // Update Area
    $updateResponse = $this->actingAs($admin)->put('/areas/' . $area->id, [
        'name' => 'Updated Area'
    ]);
    $updateResponse->assertRedirect();
    $this->assertDatabaseHas('areas', ['id' => $area->id, 'name' => 'Updated Area']);

    // Delete Area
    $deleteResponse = $this->actingAs($admin)->delete('/areas/' . $area->id);
    $deleteResponse->assertRedirect();
    $this->assertSoftDeleted('areas', ['id' => $area->id]);
});
