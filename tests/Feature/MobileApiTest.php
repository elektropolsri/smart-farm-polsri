<?php

use App\Models\User;
use App\Models\FcmToken;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
});

it('allows user to register via api', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Mobile User',
        'email' => 'mobile@example.com',
        'username' => 'mobileuser',
        'password' => 'password123',
        'password_confirmation' => 'password123'
    ]);

    $response->assertStatus(201);
    $response->assertJsonStructure(['token', 'user' => ['roles']]);
    
    $this->assertDatabaseHas('users', ['email' => 'mobile@example.com']);
    $user = User::where('email', 'mobile@example.com')->first();
    expect($user->hasRole('Viewer'))->toBeTrue();
});

it('allows user to login via api', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123')
    ]);

    $response = $this->postJson('/api/auth/login', [
        'login' => 'test@example.com',
        'password' => 'password123'
    ]);

    $response->assertStatus(200);
    $response->assertJsonStructure(['token']);
});

it('allows authenticated user to register fcm token', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/fcm-token', [
        'fcm_token' => 'dummy-fcm-token',
        'platform' => 'android'
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseHas('fcm_tokens', [
        'user_id' => $user->id,
        'fcm_token' => 'dummy-fcm-token',
        'platform' => 'android'
    ]);
});

it('allows authenticated user to remove fcm token', function () {
    $user = User::factory()->create();
    
    FcmToken::create([
        'user_id' => $user->id,
        'fcm_token' => 'dummy-fcm-token',
        'platform' => 'android'
    ]);

    $response = $this->actingAs($user)->deleteJson('/api/fcm-token', [
        'fcm_token' => 'dummy-fcm-token'
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseMissing('fcm_tokens', [
        'user_id' => $user->id,
        'fcm_token' => 'dummy-fcm-token'
    ]);
});
