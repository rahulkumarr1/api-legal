<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_log_in_and_receive_a_token(): void
    {
        $user = $this->makeUser();

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'phpunit',
        ])
            ->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role', 'role_label', 'is_active'],
            ])
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('token_type', 'Bearer');

        $this->assertNotEmpty($response->json('token'));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_inactive_users_cannot_log_in(): void
    {
        $user = $this->makeUser(['is_active' => false]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertForbidden();
    }

    public function test_the_authenticated_profile_can_be_fetched(): void
    {
        $user = $this->makeUser();

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role', 'employee');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = $this->makeUser();

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_protected_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/agreements')->assertUnauthorized();
        $this->getJson('/api/v1/agreement-meta')->assertUnauthorized();
        $this->getJson('/api/v1/users')->assertUnauthorized();
    }

    public function test_meta_returns_the_workflow_configuration(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/v1/agreement-meta')
            ->assertOk()
            ->assertJsonPath('data.legal_email', 'legal@example.com')
            ->assertJsonPath('data.md_email', 'md@example.com')
            ->assertJsonCount(4, 'data.approval_flow')
            ->assertJsonFragment(['value' => 'virtual', 'label' => 'Virtual signature']);
    }

    public function test_meta_uses_active_legal_and_md_accounts_from_the_user_table(): void
    {
        $this->makeUser([
            'role' => 'legal',
            'email' => 'legal-team@company.test',
        ]);

        $this->makeUser([
            'role' => 'md',
            'email' => 'managing-director@company.test',
        ]);

        $this->makeUser([
            'role' => 'legal',
            'email' => 'inactive-legal@company.test',
            'is_active' => false,
        ]);

        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/v1/agreement-meta')
            ->assertOk()
            ->assertJsonPath('data.legal_email', 'legal-team@company.test')
            ->assertJsonPath('data.md_email', 'managing-director@company.test');
    }

    public function test_employee_directory_returns_only_active_users_for_the_requested_role(): void
    {
        $manager = $this->makeUser([
            'role' => 'manager',
            'name' => 'Active Manager',
        ]);

        $this->makeUser([
            'role' => 'manager',
            'name' => 'Inactive Manager',
            'is_active' => false,
        ]);

        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/v1/employees?role=manager')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $manager->id);

        $this->getJson('/api/v1/employees?role=employee')->assertStatus(422);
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
