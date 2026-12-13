<?php

namespace Tests\Feature;

use App\Mail\TestMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TestMailApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser([
            'name' => 'System Administrator',
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        $this->employee = $this->makeUser([
            'name' => 'Employee User',
            'email' => 'employee@example.com',
            'role' => 'employee',
        ]);
    }

    public function test_only_administrators_can_send_test_mail(): void
    {
        Mail::fake();

        Sanctum::actingAs($this->employee);

        $this->postJson('/api/v1/mail/test', ['email' => 'ops@example.com'])
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_admin_can_send_a_test_email_to_a_recipient(): void
    {
        Mail::fake();

        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/mail/test', [
            'email' => 'ops@example.com',
            'subject' => 'SMTP check',
            'message' => 'Testing the outbound mail configuration.',
        ])
            ->assertOk()
            ->assertJsonPath('data.to', 'ops@example.com')
            ->assertJsonPath('data.subject', 'SMTP check')
            ->assertJsonPath('data.mailer', config('mail.default'));

        Mail::assertSent(TestMail::class, function (TestMail $mail) {
            return $mail->hasTo('ops@example.com')
                && $mail->subjectLine === 'SMTP check'
                && $mail->messageBody === 'Testing the outbound mail configuration.';
        });
    }

    public function test_test_mail_defaults_to_the_authenticated_user(): void
    {
        Mail::fake();

        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/mail/test')
            ->assertOk()
            ->assertJsonPath('data.to', 'admin@example.com')
            ->assertJsonPath('data.subject', 'Agreement Hub test email');

        Mail::assertSent(TestMail::class, fn (TestMail $mail) => $mail->hasTo('admin@example.com'));
    }

    public function test_test_mail_validates_the_recipient_address(): void
    {
        Mail::fake();

        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/mail/test', ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        Mail::assertNothingSent();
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
