<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Node;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected $superadmin;
    protected $normalUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Setup roles and permissions
        $permission = Permission::create(['name' => 'view activity logs']);
        
        $roleSuperadmin = Role::create(['name' => 'superadmin']);
        $roleSuperadmin->givePermissionTo($permission);
        
        $roleUser = Role::create(['name' => 'user']);

        // Setup users
        $this->superadmin = User::factory()->create();
        $this->superadmin->assignRole('superadmin');

        $this->normalUser = User::factory()->create();
        $this->normalUser->assignRole('user');
    }

    public function test_activity_log_page_requires_authentication()
    {
        $response = $this->get(route('activity-logs.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_activity_log_page_forbids_unauthorized_user()
    {
        $response = $this->actingAs($this->normalUser)
                         ->get(route('activity-logs.index'));
                         
        $response->assertStatus(403);
    }

    public function test_activity_log_page_allows_authorized_user()
    {
        $response = $this->actingAs($this->superadmin)
                         ->get(route('activity-logs.index'));
                         
        $response->assertStatus(200);
    }

    public function test_it_logs_device_updates()
    {
        // Act as superadmin so causer is recorded
        $this->actingAs($this->superadmin);

        // Create a node first because Device belongsTo Node
        $node = Node::create([
            'name' => 'Test Node',
            'protocol_type' => 'modbus_tcp',
            'modbus_ip' => '192.168.1.1',
            'modbus_port' => 502,
        ]);

        $device = Device::create([
            'node_id' => $node->id,
            'name' => 'Old Sensor',
            'modbus_scale' => 1,
        ]);

        // Update the device
        $device->update([
            'name' => 'Updated Sensor',
            'modbus_scale' => 0.5,
        ]);

        // Check if activity was logged
        $activities = Activity::where('subject_type', Device::class)
                              ->where('subject_id', $device->id)
                              ->get();
                              
        // The first activity is 'created', the second is 'updated'
        $this->assertCount(2, $activities);
        
        $updateActivity = $activities->last();
        $this->assertEquals('updated', $updateActivity->event);
        $this->assertEquals($this->superadmin->id, $updateActivity->causer_id);
        
        // Assert old and new properties are stored
        $properties = $updateActivity->properties;
        $this->assertEquals('Old Sensor', $properties['old']['name']);
        $this->assertEquals(1, $properties['old']['modbus_scale']);
        $this->assertEquals('Updated Sensor', $properties['attributes']['name']);
        $this->assertEquals(0.5, $properties['attributes']['modbus_scale']);
    }
}
