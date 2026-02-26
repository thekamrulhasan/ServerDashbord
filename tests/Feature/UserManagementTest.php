<?php

namespace Tests\Feature;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $adminUser;
    protected $normalUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        $adminRole = Role::create(['name' => 'Admin']);
        $viewerRole = Role::create(['name' => 'Viewer']);
        
        Permission::create(['name' => 'manage users'])->assignRole($adminRole);

        $this->adminUser = User::factory()->create(['is_active' => true]);
        $this->adminUser->assignRole('Admin');

        $this->normalUser = User::factory()->create(['is_active' => true]);
        $this->normalUser->assignRole('Viewer');
    }

    public function test_admin_can_access_user_management_page()
    {
        $this->actingAs($this->adminUser);
        $response = $this->get('/users');
        $response->assertStatus(200);
        $response->assertViewIs('users.index');
    }

    public function test_non_admin_cannot_access_user_management_page()
    {
        $this->actingAs($this->normalUser);
        $response = $this->get('/users');
        $response->assertStatus(403);
    }

    public function test_admin_can_create_new_user()
    {
        $this->actingAs($this->adminUser);
        
        $response = $this->post('/users', [
            'name' => 'New Test User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'roles' => ['Viewer']
        ]);

        $response->assertRedirect('/users');
        $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
        
        $newUser = User::where('email', 'newuser@example.com')->first();
        $this->assertTrue($newUser->hasRole('Viewer'));
    }

    public function test_admin_can_update_user_roles()
    {
        $this->actingAs($this->adminUser);
        
        $response = $this->put('/users/' . $this->normalUser->id, [
            'name' => 'Updated Name',
            'email' => $this->normalUser->email,
            'roles' => ['Admin'] // Changing role to Admin
        ]);

        $response->assertRedirect('/users');
        $this->assertDatabaseHas('users', ['name' => 'Updated Name']);
        
        $this->normalUser->refresh();
        $this->assertTrue($this->normalUser->hasRole('Admin'));
        $this->assertFalse($this->normalUser->hasRole('Viewer'));
    }

    public function test_admin_can_toggle_user_active_status()
    {
        $this->actingAs($this->adminUser);
        
        $this->assertTrue((bool)$this->normalUser->is_active);
        
        $response = $this->put('/users/' . $this->normalUser->id . '/toggle-active');
        $response->assertRedirect('/users');
        
        $this->normalUser->refresh();
        $this->assertFalse((bool)$this->normalUser->is_active);
    }
}
