<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SuperAdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $superAdmin;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser([
            'name' => 'System Administrator',
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        $this->superAdmin = $this->makeUser([
            'name' => 'Super Administrator',
            'email' => 'superadmin@example.com',
            'role' => 'super_admin',
        ]);

        $this->employee = $this->makeUser([
            'name' => 'Employee User',
            'email' => 'employee@example.com',
            'role' => 'employee',
        ]);
    }

    public function test_admin_cannot_assign_administrator_roles(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/users', [
            'name' => 'Another Admin',
            'email' => 'another-admin@example.com',
            'password' => 'secret-password',
            'role' => 'admin',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role']);

        $this->postJson('/api/v1/users', [
            'name' => 'Another Super Admin',
            'email' => 'another-super-admin@example.com',
            'password' => 'secret-password',
            'role' => 'super_admin',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_admin_cannot_manage_administrator_accounts(): void
    {
        Sanctum::actingAs($this->admin);

        $this->putJson('/api/v1/users/'.$this->superAdmin->id, [
            'name' => $this->superAdmin->name,
            'email' => $this->superAdmin->email,
            'role' => 'admin',
            'is_active' => true,
        ])->assertForbidden();

        $this->putJson('/api/v1/users/'.$this->admin->id, [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'admin',
            'is_active' => true,
        ])->assertForbidden();

        $this->deleteJson('/api/v1/users/'.$this->superAdmin->id)->assertForbidden();
    }

    public function test_can_manage_flag_reflects_the_hierarchy(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/v1/users')->assertOk();

        $byEmail = collect($response->json('data'))->keyBy('email');

        $this->assertFalse($byEmail['superadmin@example.com']['can_manage']);
        $this->assertFalse($byEmail['admin@example.com']['can_manage']);
        $this->assertTrue($byEmail['employee@example.com']['can_manage']);

        Sanctum::actingAs($this->superAdmin);

        $response = $this->getJson('/api/v1/users')->assertOk();
        $byEmail = collect($response->json('data'))->keyBy('email');

        $this->assertTrue($byEmail['admin@example.com']['can_manage']);
        $this->assertTrue($byEmail['superadmin@example.com']['can_manage']);
    }

    public function test_super_admin_can_create_and_manage_administrators(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $this->postJson('/api/v1/users', [
            'name' => 'Second Administrator',
            'email' => 'second-admin@example.com',
            'password' => 'secret-password',
            'role' => 'admin',
        ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'admin');

        $created = User::where('email', 'second-admin@example.com')->firstOrFail();

        $this->putJson('/api/v1/users/'.$created->id, [
            'name' => 'Promoted Administrator',
            'email' => $created->email,
            'role' => 'super_admin',
            'is_active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Promoted Administrator')
            ->assertJsonPath('data.role', 'super_admin');

        $this->deleteJson('/api/v1/users/'.$created->id)->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'email' => 'user-'.Str::lower(Str::random(8)).'@example.com',
            'password' => Hash::make('password'),
            'employee_code' => 'EMP-'.Str::upper(Str::random(8)),
            'department' => 'Operations',
            'designation' => 'Executive',
            'role' => 'employee',
            'manager_id' => null,
            'is_active' => true,
            'email_verified_at' => now(),
        ], $overrides));
    }
}
