<?php

use App\Models\User;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('returns roles and permissions in auth user api', function () {
    $user = User::factory()->create();
    $user->assignRole('Super Admin');

    $response = $this->actingAs($user, 'sanctum')->getJson('/api/auth/user');
    
    $response->assertStatus(200);
    $response->assertJsonStructure([
        'user' => [
            'id',
            'name',
            'roles',
            'permissions'
        ]
    ]);
    
    // Assert that the user object contains the Super Admin role and specific permissions
    $responseData = $response->json();
    expect($responseData['user']['roles'])->toContain('Super Admin');
    expect($responseData['user']['permissions'])->toContain('manage-roles');
});
