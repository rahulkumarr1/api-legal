<?php

namespace Tests\Feature;

use App\Mail\AgreementCompletedMail;
use App\Mail\AgreementRejectedMail;
use App\Models\Agreement;
use App\Models\AgreementApproval;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgreementWorkflowTest extends TestCase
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

        $this->manager = $this->makeUser('manager', [
            'name' => 'Priya Nair',
            'email' => 'manager@example.com',
        ]);

        $this->director = $this->makeUser('director', [
            'name' => 'Rohan Desai',
            'email' => 'director@example.com',
        ]);

        $this->employee = $this->makeUser('employee', [
            'name' => 'Aarav Mehta',
            'email' => 'employee@example.com',
            'manager_id' => $this->manager->id,
        ]);

        $this->legal = $this->makeUser('legal', [
            'name' => 'Meera Iyer',
            'email' => 'legal@example.com',
        ]);

        $this->md = $this->makeUser('md', [
            'name' => 'Vikram Shah',
            'email' => 'md@example.com',
        ]);
    }

    public function test_full_approval_chain_completes_and_emails_the_owner(): void
    {
        Mail::fake();

        $agreement = $this->createAgreement();

        $this->assertSame('pending_manager', $agreement->status);
        $this->assertSame('yearly', $agreement->tenure_type);
        $this->assertNotNull($agreement->submitted_at);
        $this->assertSame(1, $agreement->approvals()->count());

        $this->act($this->manager, $agreement, 'approve', ['signature' => 'Priya Nair'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_director');

        $this->act($this->director, $agreement, 'approve', ['signature' => 'Rohan Desai'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_legal');

        $this->act($this->legal, $agreement, 'approve', ['signature' => 'Meera Iyer'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_md');

        $this->act($this->md, $agreement, 'approve', ['signature' => 'Vikram Shah'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('message', 'Agreement approved. All approval stages are complete.');

        $agreement->refresh();

        $this->assertNotNull($agreement->completed_at);
        $this->assertSame(5, $agreement->approvals()->count());

        Mail::assertQueued(AgreementCompletedMail::class, function (AgreementCompletedMail $mail) use ($agreement) {
            return $mail->hasTo('employee@example.com')
                && $mail->details['agreement_no'] === $agreement->agreement_no
                && $mail->details['contract_type'] === 'Yearly';
        });
    }

    public function test_virtual_signature_is_required_to_approve(): void
    {
        $agreement = $this->createAgreement();

        $this->act($this->manager, $agreement, 'approve', ['comments' => 'Looks fine'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['signature']);

        $this->assertSame('pending_manager', $agreement->fresh()->status);
    }

    public function test_physical_signature_does_not_require_a_virtual_signature(): void
    {
        $agreement = $this->createAgreement(['signature_mode' => 'physical']);

        $this->act($this->manager, $agreement, 'approve', ['comments' => 'Signed in person'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_director');
    }

    public function test_rejection_requires_comments_and_emails_the_owner(): void
    {
        Mail::fake();

        $agreement = $this->createAgreement();

        $this->act($this->manager, $agreement, 'reject', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['comments']);

        $this->assertSame('pending_manager', $agreement->fresh()->status);

        $this->act($this->manager, $agreement, 'reject', [
            'comments' => 'The vendor quote is missing a GST breakdown.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $agreement->refresh();

        $this->assertNotNull($agreement->rejected_at);

        $rejection = AgreementApproval::query()
            ->where('agreement_id', $agreement->id)
            ->where('action', 'rejected')
            ->firstOrFail();

        $this->assertSame((int) $this->manager->id, (int) $rejection->approver_id);
        $this->assertSame('The vendor quote is missing a GST breakdown.', $rejection->comments);

        Mail::assertQueued(AgreementRejectedMail::class, function (AgreementRejectedMail $mail) {
            return $mail->hasTo('employee@example.com')
                && $mail->rejectedBy === 'Priya Nair'
                && $mail->comments === 'The vendor quote is missing a GST breakdown.';
        });
    }

    public function test_manager_submissions_skip_the_manager_stage(): void
    {
        $agreement = $this->createAgreementAs($this->manager, [
            'manager_id' => $this->manager->id,
        ]);

        $this->assertSame('pending_director', $agreement->status);
        $this->assertSame('manager', $agreement->approvals()->firstOrFail()->role);
    }

    public function test_incorrect_approver_cannot_act(): void
    {
        $agreement = $this->createAgreement();

        $this->act($this->director, $agreement, 'approve', ['signature' => 'Rohan Desai'])
            ->assertForbidden();

        $this->act($this->employee, $agreement, 'reject', ['comments' => 'Self reject'])
            ->assertForbidden();
    }

    public function test_draft_can_be_saved_updated_and_submitted(): void
    {
        Sanctum::actingAs($this->employee);

        $response = $this->postJson('/api/v1/agreements/draft', $this->payload([
            'purpose' => 'Initial draft notes.',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.status', 'saved_draft');

        $id = $response->json('data.id');

        $this->assertSame('Initial draft notes.', $response->json('data.purpose'));

        $this->putJson('/api/v1/agreements/'.$id.'/draft', $this->payload([
            'purpose' => 'Updated draft notes.',
        ]))
            ->assertOk()
            ->assertJsonPath('data.purpose', 'Updated draft notes.')
            ->assertJsonPath('data.status', 'saved_draft');

        $this->postJson('/api/v1/agreements/'.$id.'/draft/submit', $this->payload([
            'purpose' => 'Final draft notes.',
        ]))
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_manager');

        $agreement = Agreement::findOrFail($id);

        $this->assertNotNull($agreement->submitted_at);
        $this->assertSame(1, $agreement->approvals()->where('action', 'submitted')->count());
    }

    public function test_drafts_are_private_to_their_author(): void
    {
        Sanctum::actingAs($this->employee);

        $id = $this->postJson('/api/v1/agreements/draft', $this->payload())->json('data.id');

        Sanctum::actingAs($this->legal);

        $this->getJson('/api/v1/agreements/'.$id)->assertForbidden();
    }

    public function test_returned_agreement_can_be_resubmitted(): void
    {
        $agreement = $this->createAgreement();

        $this->act($this->manager, $agreement, 'return-for-edit', [
            'comments' => 'Please attach the renewed insurance certificate.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'returned_for_edit');

        Sanctum::actingAs($this->employee);

        $this->putJson('/api/v1/agreements/'.$agreement->id.'/resubmit', $this->payload([
            'purpose' => 'Insurance certificate attached.',
        ]))
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_manager')
            ->assertJsonPath('data.purpose', 'Insurance certificate attached.');

        $this->assertSame(1, $agreement->fresh()->approvals()->where('action', 'resubmitted')->count());
    }

    public function test_returned_agreement_can_be_resubmitted_as_a_method_spoofed_multipart_upload(): void
    {
        Storage::fake('local');

        $agreement = $this->createAgreement();

        $this->act($this->manager, $agreement, 'return-for-edit', [
            'comments' => 'Please attach the renewed insurance certificate.',
        ])->assertOk();

        Sanctum::actingAs($this->employee);

        // The browser cannot send a multipart body on a real PUT, so the SPA posts the form
        // with `_method=PUT` while the route is declared PUT|PATCH only.
        $this->call('POST', '/api/v1/agreements/'.$agreement->id.'/resubmit', $this->payload([
            'purpose' => 'Insurance certificate attached.',
            '_method' => 'PUT',
        ]), [], [
            'attachment' => UploadedFile::fake()->create('insurance.pdf', 120, 'application/pdf'),
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_manager')
            ->assertJsonPath('data.purpose', 'Insurance certificate attached.')
            ->assertJsonPath('data.attachment.name', 'insurance.pdf');

        $agreement->refresh();

        $this->assertNotNull($agreement->attachment_path);
        Storage::disk('local')->assertExists($agreement->attachment_path);
    }

    public function test_draft_can_be_updated_as_a_method_spoofed_multipart_upload(): void
    {
        Storage::fake('local');

        Sanctum::actingAs($this->employee);

        $id = $this->postJson('/api/v1/agreements/draft', $this->payload())->json('data.id');

        $this->call('POST', '/api/v1/agreements/'.$id.'/draft', $this->payload([
            'purpose' => 'Updated draft notes.',
            '_method' => 'PUT',
        ]), [], [
            'attachment' => UploadedFile::fake()->create('draft.pdf', 120, 'application/pdf'),
        ])
            ->assertOk()
            ->assertJsonPath('data.purpose', 'Updated draft notes.')
            ->assertJsonPath('data.status', 'saved_draft')
            ->assertJsonPath('data.attachment.name', 'draft.pdf');
    }

    public function test_legal_can_upload_the_legal_document_while_pending_legal_review(): void
    {
        Storage::fake('local');

        $agreement = $this->advanceTo('pending_legal');

        Sanctum::actingAs($this->legal);

        $this->postJson('/api/v1/agreements/'.$agreement->id.'/legal-document', [
            'legal_document' => UploadedFile::fake()->create('review.pdf', 120, 'application/pdf'),
        ])
            ->assertOk()
            ->assertJsonPath('data.legal_attachment.name', 'review.pdf');

        $agreement->refresh();

        $this->assertNotNull($agreement->legal_document_path);
        Storage::disk('local')->assertExists($agreement->legal_document_path);
    }

    public function test_signed_file_can_be_uploaded_after_approval(): void
    {
        Storage::fake('local');

        $agreement = $this->advanceTo('approved');

        Sanctum::actingAs($this->legal);

        $this->postJson('/api/v1/agreements/'.$agreement->id.'/signed-file', [
            'signed_file' => UploadedFile::fake()->create('signed.pdf', 120, 'application/pdf'),
        ])
            ->assertOk()
            ->assertJsonPath('data.signed_attachment.name', 'signed.pdf');

        $this->assertNotNull($agreement->fresh()->signed_file_path);
    }

    public function test_signed_file_cannot_be_uploaded_before_approval(): void
    {
        Storage::fake('local');

        $agreement = $this->createAgreement();

        Sanctum::actingAs($this->legal);

        $this->postJson('/api/v1/agreements/'.$agreement->id.'/signed-file', [
            'signed_file' => UploadedFile::fake()->create('signed.pdf', 120, 'application/pdf'),
        ])->assertForbidden();
    }

    public function test_only_the_assigned_approver_sees_the_inbox_item(): void
    {
        $agreement = $this->createAgreement();

        Sanctum::actingAs($this->manager);
        $this->getJson('/api/v1/approvals')
            ->assertOk()
            ->assertJsonPath('data.0.id', $agreement->id);

        Sanctum::actingAs($this->director);
        $this->getJson('/api/v1/approvals')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_stats_count_the_owners_agreements_and_inbox(): void
    {
        $agreement = $this->createAgreement();

        Sanctum::actingAs($this->employee);
        $this->getJson('/api/v1/agreements/stats')
            ->assertOk()
            ->assertJsonPath('data.my_total', 1)
            ->assertJsonPath('data.my_pending', 1)
            ->assertJsonPath('data.inbox_pending', 0);

        Sanctum::actingAs($this->manager);
        $this->getJson('/api/v1/agreements/stats')
            ->assertOk()
            ->assertJsonPath('data.inbox_pending', 1);

        $this->assertNotNull($agreement->id);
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

        $response = $this->postJson('/api/v1/agreements', $this->payload($overrides))
            ->assertCreated();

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

    private function advanceTo(string $status): Agreement
    {
        $agreement = $this->createAgreement();

        if ($status === 'pending_manager') {
            return $agreement;
        }

        $this->act($this->manager, $agreement, 'approve', ['signature' => 'Priya Nair'])->assertOk();

        if ($status === 'pending_director') {
            return $agreement->fresh();
        }

        $this->act($this->director, $agreement, 'approve', ['signature' => 'Rohan Desai'])->assertOk();

        if ($status === 'pending_legal') {
            return $agreement->fresh();
        }

        if ($status === 'pending_md') {
            $this->act($this->legal, $agreement, 'approve', ['signature' => 'Meera Iyer'])->assertOk();

            return $agreement->fresh();
        }

        $this->act($this->legal, $agreement, 'approve', ['signature' => 'Meera Iyer'])->assertOk();
        $this->act($this->md, $agreement, 'approve', ['signature' => 'Vikram Shah'])->assertOk();

        return $agreement->fresh();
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
