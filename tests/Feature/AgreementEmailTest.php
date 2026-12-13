<?php

namespace Tests\Feature;

use App\Mail\AgreementCompletedMail;
use App\Mail\AgreementRejectedMail;
use App\Models\User;
use App\Services\AgreementMailService;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgreementEmailTest extends TestCase
{
    public function test_completion_email_is_queued_for_the_agreement_owner(): void
    {
        Mail::fake();

        app(AgreementMailService::class)->sendCompleted($this->agreement());

        Mail::assertQueued(AgreementCompletedMail::class, function (AgreementCompletedMail $mail) {
            return $mail->hasTo('aarav@example.com')
                && $mail->details['agreement_no'] === 'CQ2171670210'
                && $mail->details['contract_type'] === 'Yearly'
                && $mail->details['contract_tenure'] === 'Yearly'
                && $mail->details['effective_from'] === '01 Dec 2026';
        });
    }

    public function test_rejection_email_includes_comments_and_the_approver(): void
    {
        Mail::fake();

        app(AgreementMailService::class)->sendRejected($this->agreement(), [
            'rejected_by' => 'Priya Nair',
            'rejected_by_role' => 'Manager',
            'comments' => 'Budget exceeds the approved limit.',
            'rejected_at' => '2026-11-25 09:30:00',
        ]);

        Mail::assertQueued(AgreementRejectedMail::class, function (AgreementRejectedMail $mail) {
            return $mail->hasTo('aarav@example.com')
                && $mail->rejectedBy === 'Priya Nair'
                && $mail->rejectedByRole === 'Manager'
                && $mail->comments === 'Budget exceeds the approved limit.'
                && $mail->details['contract_tenure'] === 'Yearly';
        });
    }

    public function test_rejection_email_requires_comments(): void
    {
        Mail::fake();

        $this->expectException(InvalidArgumentException::class);

        try {
            app(AgreementMailService::class)->sendRejected($this->agreement(), [
                'rejected_by' => 'Priya Nair',
                'comments' => '   ',
            ]);
        } finally {
            Mail::assertNothingQueued();
        }
    }

    public function test_email_views_render(): void
    {
        Mail::fake();

        $service = app(AgreementMailService::class);
        $service->sendCompleted($this->agreement());
        $service->sendRejected($this->agreement(), [
            'rejected_by' => 'Priya Nair',
            'rejected_by_role' => 'Manager',
            'comments' => 'Budget exceeds the approved limit.',
            'rejected_at' => '2026-11-25 09:30:00',
        ]);

        $completed = Mail::queued(AgreementCompletedMail::class)->first();
        $rejected = Mail::queued(AgreementRejectedMail::class)->first();

        $this->assertSame('Yearly Contract | Contract Number | CQ2171670210', $completed->envelope()->subject);
        $this->assertSame('Yearly Contract | Contract Number | CQ2171670210', $rejected->envelope()->subject);

        $completedHtml = view('emails.agreements.completed', ['details' => $completed->details])->render();
        $this->assertStringContainsString('Contract approved', $completedHtml);
        $this->assertStringContainsString('CQ2171670210', $completedHtml);

        $rejectedHtml = view('emails.agreements.rejected', [
            'details' => $rejected->details,
            'rejectedBy' => $rejected->rejectedBy,
            'rejectedByRole' => $rejected->rejectedByRole,
            'comments' => $rejected->comments,
            'rejectedAt' => $rejected->rejectedAt,
        ])->render();
        $this->assertStringContainsString('Contract rejected', $rejectedHtml);
        $this->assertStringContainsString('Priya Nair', $rejectedHtml);
        $this->assertStringContainsString('Budget exceeds the approved limit.', $rejectedHtml);

        $this->assertStringContainsString(
            'Contract Number: CQ2171670210',
            view('emails.agreements.completed-text', ['details' => $completed->details])->render()
        );
        $this->assertStringContainsString(
            'Rejection comments: Budget exceeds the approved limit.',
            view('emails.agreements.rejected-text', [
                'details' => $rejected->details,
                'rejectedBy' => $rejected->rejectedBy,
                'rejectedByRole' => $rejected->rejectedByRole,
                'comments' => $rejected->comments,
                'rejectedAt' => $rejected->rejectedAt,
            ])->render()
        );
    }

    public function test_completed_endpoint_queues_the_email(): void
    {
        Mail::fake();
        Sanctum::actingAs(new User(['name' => 'Admin', 'email' => 'admin@example.com']));

        $this->postJson('/api/v1/agreements/emails/completed', [
            'agreement_no' => 'CQ2171670210',
            'user_name' => 'Aarav Mehta',
            'user_email' => 'aarav@example.com',
            'vendor_name' => 'Acme Supplies Pvt Ltd',
            'vendor_email' => 'billing@acmesupplies.test',
            'effective_from' => '2026-12-01',
            'contract_tenure' => 'Yearly',
            'date_created' => '2026-11-24',
            'remarks' => 'Annual stationery supply contract.',
        ])
            ->assertStatus(202)
            ->assertJsonPath('message', 'Completion email queued for delivery.');

        Mail::assertQueued(AgreementCompletedMail::class);
    }

    public function test_rejected_endpoint_requires_comments(): void
    {
        Mail::fake();
        Sanctum::actingAs(new User(['name' => 'Admin', 'email' => 'admin@example.com']));

        $this->postJson('/api/v1/agreements/emails/rejected', [
            'agreement_no' => 'CQ2171670210',
            'user_name' => 'Aarav Mehta',
            'user_email' => 'aarav@example.com',
            'rejected_by' => 'Priya Nair',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['comments']);

        Mail::assertNothingQueued();
    }

    /**
     * @return array<string, mixed>
     */
    private function agreement(): array
    {
        return [
            'agreement_no' => 'CQ2171670210',
            'tenure_type' => 'yearly',
            'tenure_start' => '2026-12-01',
            'purpose' => 'Annual stationery supply contract.',
            'created_at' => '2026-11-24 10:15:00',
            'employee' => [
                'name' => 'Aarav Mehta',
                'email' => 'aarav@example.com',
            ],
            'vendor_name' => 'Acme Supplies Pvt Ltd',
            'vendor_email' => 'billing@acmesupplies.test',
        ];
    }
}
