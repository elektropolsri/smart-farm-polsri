<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('prevents viewers from accessing roles management', function () {
    $user = User::factory()->create();
    $user->assignRole('Viewer');

    $response = $this->actingAs($user)->get('/roles');
    $response->assertStatus(403);
});

it('allows super admins to access roles management', function () {
    $user = User::factory()->create();
    $user->assignRole('Super Admin');

    $response = $this->actingAs($user)->get('/roles');
    $response->assertStatus(200);
});

it('prevents deleting super admin role', function () {
    $user = User::factory()->create();
    $user->assignRole('Super Admin');

    $superAdminRole = Role::where('name', 'Super Admin')->first();

    $response = $this->actingAs($user)->delete("/roles/{$superAdminRole->id}");
    $response->assertRedirect(route('roles.index'));
    $response->assertSessionHasErrors('error');
    
    // Ensure role still exists
    $this->assertDatabaseHas('roles', ['name' => 'Super Admin']);
});

it('prevents modifying super admin role name', function () {
    $user = User::factory()->create();
    $user->assignRole('Super Admin');

    $superAdminRole = Role::where('name', 'Super Admin')->first();

    $response = $this->actingAs($user)->put("/roles/{$superAdminRole->id}", [
        'name' => 'Hacked Admin'
    ]);
    
    $response->assertRedirect(route('roles.index'));
    $response->assertSessionHasErrors('error');
    
    // Ensure role name was not changed
    $this->assertDatabaseHas('roles', ['name' => 'Super Admin']);
});
