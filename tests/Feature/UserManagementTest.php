<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser([
            'name' => 'System Administrator',
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        $this->manager = $this->makeUser([
            'name' => 'Manager User',
            'email' => 'manager@example.com',
            'role' => 'manager',
        ]);

        $this->employee = $this->makeUser([
            'name' => 'Employee User',
            'email' => 'employee@example.com',
            'manager_id' => $this->manager->id,
        ]);
    }

    public function test_only_administrators_can_list_users(): void
    {
        Sanctum::actingAs($this->employee);
        $this->getJson('/api/v1/users')->assertForbidden();

        Sanctum::actingAs($this->admin);
        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_users_can_be_searched_and_filtered(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/users?q=Employee')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'employee@example.com');

        $this->getJson('/api/v1/users?role=manager')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->manager->id);
    }

    public function test_admin_can_create_a_user(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/users', [
            'name' => 'New Director',
            'email' => 'new-director@example.com',
            'password' => 'secret-password',
            'employee_code' => 'EMP-7777',
            'department' => 'Finance',
            'designation' => 'Director',
            'role' => 'director',
            'is_active' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'new-director@example.com')
            ->assertJsonPath('data.role_label', 'Director');

        $created = User::where('email', 'new-director@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('secret-password', $created->password));
    }

    public function test_create_user_validation_rejects_duplicate_email_and_bad_manager(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/users', [
            'name' => 'Duplicate',
            'email' => $this->employee->email,
            'password' => 'secret-password',
            'role' => 'employee',
            'manager_id' => $this->employee->id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'manager_id']);
    }

    public function test_admin_can_update_a_user_without_changing_the_password(): void
    {
        Sanctum::actingAs($this->admin);

        $originalHash = $this->employee->password;

        $this->putJson('/api/v1/users/'.$this->employee->id, [
            'name' => 'Updated Employee',
            'email' => 'employee-updated@example.com',
            'employee_code' => $this->employee->employee_code,
            'department' => 'Procurement',
            'designation' => 'Senior Executive',
            'role' => 'employee',
            'manager_id' => $this->manager->id,
            'is_active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Employee')
            ->assertJsonPath('data.email', 'employee-updated@example.com');

        $this->employee->refresh();

        $this->assertSame($originalHash, $this->employee->password);
    }

    public function test_admin_cannot_deactivate_or_demote_their_own_account(): void
    {
        Sanctum::actingAs($this->admin);

        $this->putJson('/api/v1/users/'.$this->admin->id, [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'employee',
            'is_active' => false,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role', 'is_active']);
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        Sanctum::actingAs($this->admin);

        $this->deleteJson('/api/v1/users/'.$this->admin->id)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['user']);
    }

    public function test_referenced_users_must_be_deactivated_instead_of_deleted(): void
    {
        Sanctum::actingAs($this->admin);

        $this->deleteJson('/api/v1/users/'.$this->manager->id)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['user']);

        $this->assertDatabaseHas('users', ['id' => $this->manager->id]);
    }

    public function test_unreferenced_users_can_be_deleted(): void
    {
        $unused = $this->makeUser([
            'email' => 'unused@example.com',
            'role' => 'legal',
        ]);

        Sanctum::actingAs($this->admin);

        $this->deleteJson('/api/v1/users/'.$unused->id)->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $unused->id]);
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
