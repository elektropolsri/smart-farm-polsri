<?php

use App\Models\User;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('allows viewers to access logs', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('Viewer');

    // Alarm logs
    $response = $this->actingAs($viewer)->get('/alarm-logs');
    $response->assertStatus(200);

    // Connection logs requires 'view-connection-logs', usually not for Viewer
    $response2 = $this->actingAs($viewer)->get('/connection-logs');
    $response2->assertStatus(403);

    // Device readings logs
    $response3 = $this->actingAs($viewer)->get('/logs');
    $response3->assertStatus(200);
});

it('allows admins to access connection logs', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    $response = $this->actingAs($admin)->get('/connection-logs');
    $response->assertStatus(200);
});
