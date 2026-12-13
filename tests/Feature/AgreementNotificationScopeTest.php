<?php

namespace Tests\Feature;

use App\Mail\AgreementCompletedMail;
use App\Mail\AgreementPendingApprovalMail;
use App\Mail\AgreementReturnedMail;
use App\Models\Agreement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Covers the notification and visibility requirements: attachments and comments
 * in the mail bodies, a mail to the submitter on send-back-for-edit, a legal
 * copy on final approval, and the all-agreements register for legal/MD/admin.
 */
class AgreementNotificationScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $manager;

    private User $director;

    private User $legal;

    private User $md;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = $this->makeUser('manager', ['name' => 'Priya Nair', 'email' => 'manager@example.com']);

        $this->director = $this->makeUser('director', ['name' => 'Rohan Desai', 'email' => 'director@example.com']);

        $this->employee = $this->makeUser('employee', [
            'name' => 'Aarav Mehta',
            'email' => 'employee@example.com',
            'manager_id' => $this->manager->id,
        ]);

        $this->legal = $this->makeUser('legal', ['name' => 'Meera Iyer', 'email' => 'legal@example.com']);

        $this->md = $this->makeUser('md', ['name' => 'Vikram Shah', 'email' => 'md@example.com']);
    }

    public function test_send_back_for_edit_emails_the_submitter_with_the_comment(): void
    {
        Mail::fake();

        $agreement = $this->createAgreement();

        $this->act($this->manager, $agreement, 'return-for-edit', [
            'comments' => 'Please attach the revised rate card.',
        ])->assertOk();

        Mail::assertQueued(AgreementReturnedMail::class, function (AgreementReturnedMail $mail) {
            return $mail->hasTo('employee@example.com')
                && $mail->comments === 'Please attach the revised rate card.'
                && $mail->returnedBy === 'Priya Nair';
        });

        /** @var AgreementReturnedMail $mail */
        $mail = Mail::queued(AgreementReturnedMail::class)->first();

        $html = view('emails.agreements.returned', [
            'details' => $mail->details,
            'returnedBy' => $mail->returnedBy,
            'returnedByRole' => $mail->returnedByRole,
            'comments' => $mail->comments,
            'returnedAt' => $mail->returnedAt,
        ])->render();

        $this->assertStringContainsString('Please attach the revised rate card.', $html);
        $this->assertStringContainsString('Priya Nair', $html);
    }

    public function test_final_approval_emails_legal_with_the_approver_comment(): void
    {
        Mail::fake();

        $agreement = $this->createAgreement();

        $this->act($this->manager, $agreement, 'approve', ['signature' => 'Priya Nair'])->assertOk();
        $this->act($this->director, $agreement, 'approve', ['signature' => 'Rohan Desai'])->assertOk();
        $this->act($this->legal, $agreement, 'approve', ['signature' => 'Meera Iyer'])->assertOk();
        $this->act($this->md, $agreement->fresh(), 'approve', [
            'signature' => 'Vikram Shah',
            'comments' => 'Approved for the new financial year.',
        ])->assertOk();

        Mail::assertQueued(AgreementCompletedMail::class, fn (AgreementCompletedMail $mail) => $mail->hasTo('employee@example.com'));

        // The legal address stored on the agreement (the active legal user) gets its own copy.
        Mail::assertQueued(AgreementCompletedMail::class, function (AgreementCompletedMail $mail) {
            return $mail->hasTo('legal@example.com') && $mail->audience === 'legal';
        });

        /** @var AgreementCompletedMail $legalMail */
        $legalMail = Mail::queued(AgreementCompletedMail::class)
            ->first(fn (AgreementCompletedMail $mail) => $mail->hasTo('legal@example.com'));

        $this->assertSame('Approved for the new financial year.', $legalMail->comments);

        $html = view('emails.agreements.completed', [
            'details' => $legalMail->details,
            'audience' => $legalMail->audience,
            'comments' => $legalMail->comments,
            'approvedBy' => $legalMail->approvedBy,
        ])->render();

        $this->assertStringContainsString('Signed copy required', $html);
        $this->assertStringContainsString('Approved for the new financial year.', $html);
    }

    public function test_notifications_carry_the_uploaded_attachment(): void
    {
        Mail::fake();
        Storage::fake('local');

        Sanctum::actingAs($this->employee);

        $this->postJson('/api/v1/agreements', array_merge($this->payload(), [
            'attachment' => UploadedFile::fake()->create('contract.pdf', 120, 'application/pdf'),
        ]))->assertCreated();

        /** @var AgreementPendingApprovalMail $mail */
        $mail = Mail::queued(AgreementPendingApprovalMail::class)->first();

        $this->assertNotNull($mail, 'The approver should be notified about the new agreement.');
        $this->assertSame('contract.pdf', $mail->details['attachments'][0]['name'] ?? null);
        $this->assertCount(1, $mail->attachments());
        $this->assertSame('contract.pdf', $mail->attachments()[0]->as);
    }

    public function test_legal_md_and_admin_list_every_agreement(): void
    {
        $mine = $this->createAgreement();

        $other = $this->makeUser('employee', ['manager_id' => $this->manager->id]);
        $theirs = $this->createAgreementAs($other);

        foreach ([$this->legal, $this->md, $this->makeUser('admin')] as $viewer) {
            Sanctum::actingAs($viewer);

            $ids = collect($this->getJson('/api/v1/agreements?scope=all')->assertOk()->json('data'))
                ->pluck('id')
                ->all();

            $this->assertContains($mine->id, $ids, $viewer->role.' should see every agreement.');
            $this->assertContains($theirs->id, $ids, $viewer->role.' should see every agreement.');

            $this->getJson('/api/v1/agreements/stats?scope=all')
                ->assertOk()
                ->assertJsonPath('data.scope', 'all')
                ->assertJsonPath('data.my_total', 2);
        }
    }

    public function test_employee_scope_all_falls_back_to_their_own_agreements(): void
    {
        $mine = $this->createAgreement();

        $other = $this->makeUser('employee', ['manager_id' => $this->manager->id]);
        $theirs = $this->createAgreementAs($other);

        Sanctum::actingAs($this->employee);

        $ids = collect($this->getJson('/api/v1/agreements?scope=all')->assertOk()->json('data'))
            ->pluck('id')
            ->all();

        $this->assertSame([$mine->id], $ids);
        $this->assertNotContains($theirs->id, $ids);

        $this->getJson('/api/v1/agreements/stats?scope=all')
            ->assertOk()
            ->assertJsonPath('data.scope', 'mine')
            ->assertJsonPath('data.my_total', 1);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createAgreement(array $overrides = []): Agreement
    {
        return $this->createAgreementAs($this->employee, $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createAgreementAs(User $actor, array $overrides = []): Agreement
    {
        Sanctum::actingAs($actor);

        $response = $this->postJson('/api/v1/agreements', $this->payload($overrides))->assertCreated();

        return Agreement::findOrFail($response->json('data.id'));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function act(User $actor, Agreement $agreement, string $action, array $payload = [])
    {
        Sanctum::actingAs($actor);

        return $this->postJson('/api/v1/agreements/'.$agreement->id.'/'.$action, $payload);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'manager_id' => $this->manager->id,
            'director_id' => $this->director->id,
            'tenure_type' => 'yearly',
            'signature_mode' => 'virtual',
            'purpose' => 'Annual stationery supply contract.',
            'vendor_name' => 'Acme Supplies Pvt Ltd',
            'vendor_email' => 'billing@acmesupplies.test',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeUser(string $role, array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst($role).' User',
            'email' => $role.'-'.Str::lower(Str::random(8)).'@example.com',
            'password' => Hash::make('password'),
            'employee_code' => 'EMP-'.Str::upper(Str::random(8)),
            'department' => 'Operations',
            'designation' => ucfirst($role),
            'role' => $role,
            'manager_id' => null,
            'is_active' => true,
            'email_verified_at' => now(),
        ], $overrides));
    }
}