<?php

namespace Tests\Feature;

use App\Mail\AgreementPendingApprovalMail;
use App\Models\Agreement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Every move into a pending approval stage must mail the approver: a first
 * submission, a draft being submitted, and a returned agreement resubmitted.
 */
class AgreementSubmissionMailTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $manager;

    private User $director;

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

        $this->makeUser('legal', ['name' => 'Meera Iyer', 'email' => 'legal@example.com']);
        $this->makeUser('md', ['name' => 'Vikram Shah', 'email' => 'md@example.com']);
    }

    public function test_a_first_submission_mails_the_manager_without_a_resubmission_notice(): void
    {
        Mail::fake();

        $this->createAgreement();

        /** @var AgreementPendingApprovalMail $mail */
        $mail = Mail::queued(AgreementPendingApprovalMail::class)->first();

        $this->assertNotNull($mail, 'The manager should be mailed when an agreement is first submitted.');
        $this->assertTrue($mail->hasTo('manager@example.com'));
        $this->assertFalse($mail->resubmitted);
        $this->assertNull($mail->comments);

        $this->assertStringNotContainsString(
            'returned for changes',
            $this->renderHtml($mail)
        );
    }

    public function test_resubmitting_a_returned_agreement_mails_the_approver_again(): void
    {
        Mail::fake();

        $agreement = $this->createAgreement();

        $this->act($this->manager, $agreement, 'return-for-edit', [
            'comments' => 'Please attach the renewed insurance certificate.',
        ])->assertOk();

        $this->assertCount(
            1,
            Mail::queued(AgreementPendingApprovalMail::class),
            'Being sent back for edits must not mail the approver a second pending request.'
        );

        Sanctum::actingAs($this->employee);

        $this->putJson('/api/v1/agreements/'.$agreement->id.'/resubmit', $this->payload([
            'purpose' => 'Insurance certificate attached.',
        ]))
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_manager');

        $queued = Mail::queued(AgreementPendingApprovalMail::class);

        $this->assertCount(2, $queued, 'The resubmission must mail the approver a fresh pending request.');

        /** @var AgreementPendingApprovalMail $mail */
        $mail = $queued->last();

        $this->assertTrue($mail->hasTo('manager@example.com'));
        $this->assertTrue($mail->resubmitted);
        $this->assertSame('Please attach the renewed insurance certificate.', $mail->comments);
        $this->assertSame('Priya Nair', $mail->previousApprover);
        $this->assertSame('Insurance certificate attached.', $mail->details['remarks']);
    }

    public function test_the_resubmission_email_says_it_was_sent_back_and_repeats_the_reason(): void
    {
        Mail::fake();

        $agreement = $this->createAgreement();

        $this->act($this->manager, $agreement, 'return-for-edit', [
            'comments' => 'Please attach the renewed insurance certificate.',
        ])->assertOk();

        Sanctum::actingAs($this->employee);

        $this->putJson('/api/v1/agreements/'.$agreement->id.'/resubmit', $this->payload())->assertOk();

        /** @var AgreementPendingApprovalMail $mail */
        $mail = Mail::queued(AgreementPendingApprovalMail::class)->last();

        $html = $this->renderHtml($mail);

        $this->assertStringContainsString('This agreement was returned for changes and has now been resubmitted.', $html);
        $this->assertStringContainsString('Why it was sent back (Priya Nair):', $html);
        $this->assertStringContainsString('Please attach the renewed insurance certificate.', $html);
        $this->assertStringContainsString('Approve', $html);

        $text = view('emails.agreements.pending-approval-text', $this->viewData($mail))->render();

        $this->assertStringContainsString('It is pending your approval again.', $text);
        $this->assertStringContainsString('Why it was sent back (Priya Nair):', $text);
        $this->assertStringContainsString('Please attach the renewed insurance certificate.', $text);
    }

    public function test_a_manager_resubmission_mails_the_director_next(): void
    {
        Mail::fake();

        Sanctum::actingAs($this->manager);

        $response = $this->postJson('/api/v1/agreements', $this->payload([
            'manager_id' => $this->manager->id,
        ]))->assertCreated();

        $agreement = Agreement::findOrFail($response->json('data.id'));

        $this->assertSame('pending_director', $agreement->status);

        $this->act($this->director, $agreement, 'return-for-edit', [
            'comments' => 'The tenure end date must match the renewal date.',
        ])->assertOk();

        Sanctum::actingAs($this->manager);

        $this->putJson('/api/v1/agreements/'.$agreement->id.'/resubmit', $this->payload([
            'manager_id' => $this->manager->id,
            'tenure_end' => '2027-12-31',
        ]))
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_director');

        /** @var AgreementPendingApprovalMail $mail */
        $mail = Mail::queued(AgreementPendingApprovalMail::class)->last();

        $this->assertTrue($mail->hasTo('director@example.com'));
        $this->assertTrue($mail->resubmitted);
        $this->assertSame('The tenure end date must match the renewal date.', $mail->comments);
        $this->assertSame('Rohan Desai', $mail->previousApprover);
    }

    public function test_submitting_a_saved_draft_mails_the_approver(): void
    {
        Mail::fake();

        Sanctum::actingAs($this->employee);

        $id = $this->postJson('/api/v1/agreements/draft', $this->payload())->json('data.id');

        $this->assertCount(0, Mail::queued(AgreementPendingApprovalMail::class), 'A saved draft is not pending approval yet.');

        $this->postJson('/api/v1/agreements/'.$id.'/draft/submit', $this->payload())
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_manager');

        /** @var AgreementPendingApprovalMail $mail */
        $mail = Mail::queued(AgreementPendingApprovalMail::class)->first();

        $this->assertNotNull($mail, 'Submitting a draft must mail the approver.');
        $this->assertTrue($mail->hasTo('manager@example.com'));
        $this->assertFalse($mail->resubmitted);
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(AgreementPendingApprovalMail $mail): array
    {
        return [
            'details' => $mail->details,
            'approverName' => $mail->approverName,
            'stageLabel' => $mail->stageLabel,
            'approveUrl' => $mail->approveUrl,
            'rejectUrl' => $mail->rejectUrl,
            'comments' => $mail->comments,
            'previousApprover' => $mail->previousApprover,
            'resubmitted' => $mail->resubmitted,
        ];
    }

    private function renderHtml(AgreementPendingApprovalMail $mail): string
    {
        return view('emails.agreements.pending-approval', $this->viewData($mail))->render();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createAgreement(array $overrides = []): Agreement
    {
        Sanctum::actingAs($this->employee);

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
            'tenure_start' => '2026-12-01',
            'tenure_end' => '2027-11-30',
            'signature_mode' => 'virtual',
            'purpose' => 'Annual stationery supply contract.',
            'first_party_office' => 'pune',
            'second_party' => 'Acme Supplies Pvt Ltd',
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