<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('prevents viewers from managing users', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('Viewer');

    $response = $this->actingAs($viewer)->get('/users');
    $response->assertStatus(403);
});

it('allows super admins to access users management', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    $response = $this->actingAs($admin)->get('/users');
    $response->assertStatus(200);
});

it('allows super admins to create users with roles', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    $response = $this->actingAs($admin)->post('/users', [
        'name' => 'New Test User',
        'email' => 'newuser@example.com',
        'username' => 'newuser123',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'Engineer'
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
    
    $newUser = User::where('email', 'newuser@example.com')->first();
    expect($newUser->hasRole('Engineer'))->toBeTrue();

    // Update User
    $updateResponse = $this->actingAs($admin)->put('/users/' . $newUser->id, [
        'name' => 'Updated User',
        'email' => 'newuser@example.com',
        'username' => 'newuser123',
        'role' => 'Operator',
    ]);
    
    $updateResponse->assertRedirect();
    $updateResponse->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['id' => $newUser->id, 'name' => 'Updated User']);
    
    // Refresh to check role update
    $newUser->refresh();
    expect($newUser->hasRole('Operator'))->toBeTrue();

    // Delete User
    $deleteResponse = $this->actingAs($admin)->delete('/users/' . $newUser->id);
    $deleteResponse->assertRedirect();
    $this->assertDatabaseMissing('users', ['id' => $newUser->id]);
});
