<?php

namespace Tests\Feature;

use App\Enums\AgreementStatus;
use App\Enums\SignatureMode;
use App\Enums\UserRole;
use App\Mail\AgreementPendingApprovalMail;
use App\Mail\AgreementRejectedMail;
use App\Mail\AgreementStageApprovedMail;
use App\Models\Agreement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AgreementEmailActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitting_and_approving_notifies_owner_and_next_approver(): void
    {
        Mail::fake();

        $director = User::factory()->create(['role' => UserRole::DIRECTOR, 'is_active' => true]);
        $manager = User::factory()->create(['role' => UserRole::MANAGER, 'is_active' => true]);
        $employee = User::factory()->create([
            'role' => UserRole::EMPLOYEE,
            'manager_id' => $manager->id,
            'is_active' => true,
        ]);

        $this->actingAs($employee, 'sanctum')->postJson('/api/v1/agreements', [
            'tenure_type' => 'yearly',
            'tenure_start' => '2026-01-01',
            'tenure_end' => '2026-12-31',
            'signature_mode' => SignatureMode::PHYSICAL,
            'purpose' => 'Cloud hosting renewal',
            'vendor_name' => 'CloudCo',
            'vendor_email' => 'billing@cloudco.test',
            'manager_id' => $manager->id,
            'director_id' => $director->id,
        ])->assertCreated();

        Mail::assertQueued(AgreementPendingApprovalMail::class, function ($mail) use ($manager) {
            return $mail->hasTo($manager->email);
        });

        $agreement = Agreement::firstOrFail();

        $this->actingAs($manager, 'sanctum')->postJson("/api/v1/agreements/{$agreement->id}/approve", [
            'comments' => 'Looks good',
        ])->assertOk();

        Mail::assertQueued(AgreementStageApprovedMail::class, function ($mail) use ($employee) {
            return $mail->hasTo($employee->email);
        });

        Mail::assertQueued(AgreementPendingApprovalMail::class, function ($mail) use ($director) {
            return $mail->hasTo($director->email);
        });
    }

    public function test_agreement_can_be_approved_using_signed_email_link(): void
    {
        Mail::fake();

        $director = User::factory()->create(['role' => UserRole::DIRECTOR, 'is_active' => true]);
        $manager = User::factory()->create(['role' => UserRole::MANAGER, 'is_active' => true]);
        $employee = User::factory()->create([
            'role' => UserRole::EMPLOYEE,
            'manager_id' => $manager->id,
            'is_active' => true,
        ]);

        $agreement = Agreement::create([
            'agreement_no' => 'AGR-2026-0001',
            'user_id' => $employee->id,
            'manager_id' => $manager->id,
            'director_id' => $director->id,
            'tenure_type' => 'yearly',
            'tenure_start' => '2026-01-01',
            'tenure_end' => '2026-12-31',
            'signature_mode' => SignatureMode::PHYSICAL,
            'purpose' => 'Email approval test',
            'legal_email' => 'legal@example.test',
            'md_email' => 'md@example.test',
            'status' => AgreementStatus::PENDING_MANAGER,
            'submitted_at' => now(),
        ]);

        $showUrl = URL::temporarySignedRoute('agreements.email-action.show', now()->addDay(), [
            'agreement' => $agreement->id,
            'user' => $manager->id,
            'action' => 'approve',
        ]);

        $this->get($showUrl)
            ->assertOk()
            ->assertSee('Confirm Agreement Approval');

        $submitUrl = URL::temporarySignedRoute('agreements.email-action.submit', now()->addDay(), [
            'agreement' => $agreement->id,
            'user' => $manager->id,
            'action' => 'approve',
        ]);

        $this->post($submitUrl, [
            'comments' => 'Approved via email',
        ])
            ->assertOk()
            ->assertSee('Agreement Approved');

        $this->assertDatabaseHas('agreements', [
            'id' => $agreement->id,
            'status' => AgreementStatus::PENDING_DIRECTOR,
        ]);

        Mail::assertQueued(AgreementStageApprovedMail::class, function ($mail) use ($employee) {
            return $mail->hasTo($employee->email);
        });
    }

    public function test_agreement_can_be_rejected_using_signed_email_link(): void
    {
        Mail::fake();

        $director = User::factory()->create(['role' => UserRole::DIRECTOR, 'is_active' => true]);
        $manager = User::factory()->create(['role' => UserRole::MANAGER, 'is_active' => true]);
        $employee = User::factory()->create([
            'role' => UserRole::EMPLOYEE,
            'manager_id' => $manager->id,
            'is_active' => true,
        ]);

        $agreement = Agreement::create([
            'agreement_no' => 'AGR-2026-0002',
            'user_id' => $employee->id,
            'manager_id' => $manager->id,
            'director_id' => $director->id,
            'tenure_type' => 'yearly',
            'tenure_start' => '2026-01-01',
            'tenure_end' => '2026-12-31',
            'signature_mode' => SignatureMode::PHYSICAL,
            'purpose' => 'Email rejection test',
            'legal_email' => 'legal@example.test',
            'md_email' => 'md@example.test',
            'status' => AgreementStatus::PENDING_MANAGER,
            'submitted_at' => now(),
        ]);

        $submitUrl = URL::temporarySignedRoute('agreements.email-action.submit', now()->addDay(), [
            'agreement' => $agreement->id,
            'user' => $manager->id,
            'action' => 'reject',
        ]);

        $this->post($submitUrl, [
            'comments' => 'Missing vendor quote',
        ])
            ->assertOk()
            ->assertSee('Agreement Rejected');

        $this->assertDatabaseHas('agreements', [
            'id' => $agreement->id,
            'status' => AgreementStatus::REJECTED,
        ]);

        Mail::assertQueued(AgreementRejectedMail::class, function ($mail) use ($employee) {
            return $mail->hasTo($employee->email);
        });
    }

    public function test_unsigned_email_action_is_forbidden(): void
    {
        $manager = User::factory()->create(['role' => UserRole::MANAGER]);
        $employee = User::factory()->create(['role' => UserRole::EMPLOYEE, 'manager_id' => $manager->id]);

        $agreement = Agreement::create([
            'agreement_no' => 'AGR-2026-0003',
            'user_id' => $employee->id,
            'manager_id' => $manager->id,
            'tenure_type' => 'yearly',
            'tenure_start' => '2026-01-01',
            'tenure_end' => '2026-12-31',
            'signature_mode' => SignatureMode::PHYSICAL,
            'purpose' => 'Unsigned test',
            'legal_email' => 'legal@example.test',
            'md_email' => 'md@example.test',
            'status' => AgreementStatus::PENDING_MANAGER,
            'submitted_at' => now(),
        ]);

        $this->get("/agreements/{$agreement->id}/email-action?user={$manager->id}&action=approve")
            ->assertForbidden();
    }
}
