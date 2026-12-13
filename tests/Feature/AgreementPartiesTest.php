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
 * The two contracting parties of an agreement: the fixed first party
 * (Misumi India Pvt Ltd) with the signing office, and the typed second party.
 */
class AgreementPartiesTest extends TestCase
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

    public function test_meta_exposes_the_first_party_and_its_offices(): void
    {
        Sanctum::actingAs($this->employee);

        $response = $this->getJson('/api/v1/agreement-meta')->assertOk();

        $this->assertSame('Misumi India Pvt Ltd', $response->json('data.first_party.name'));
        $this->assertSame(
            [
                ['value' => 'pune', 'label' => 'Pune'],
                ['value' => 'bangalore', 'label' => 'Bangalore'],
                ['value' => 'gurgaon', 'label' => 'Gurgaon'],
            ],
            $response->json('data.first_party.offices')
        );
    }

    public function test_an_agreement_stores_both_parties_and_returns_them(): void
    {
        $agreement = $this->createAgreement([
            'first_party_office' => 'bangalore',
            'second_party' => 'Acme Supplies Pvt Ltd',
        ]);

        $this->assertSame('Misumi India Pvt Ltd', $agreement->first_party_name);
        $this->assertSame('bangalore', $agreement->first_party_office);
        $this->assertSame('Acme Supplies Pvt Ltd', $agreement->second_party);
        $this->assertSame('Misumi India Pvt Ltd · Bangalore', $agreement->firstPartyLabel());
        $this->assertSame('Bangalore', $agreement->firstPartyOfficeLabel());

        $this->getJson('/api/v1/agreements/'.$agreement->id)
            ->assertOk()
            ->assertJsonPath('data.first_party_name', 'Misumi India Pvt Ltd')
            ->assertJsonPath('data.first_party_office', 'bangalore')
            ->assertJsonPath('data.first_party_office_label', 'Bangalore')
            ->assertJsonPath('data.first_party_label', 'Misumi India Pvt Ltd · Bangalore')
            ->assertJsonPath('data.second_party', 'Acme Supplies Pvt Ltd');
    }

    public function test_an_unknown_office_is_rejected(): void
    {
        Sanctum::actingAs($this->employee);

        $this->postJson('/api/v1/agreements', $this->payload(['first_party_office' => 'mumbai']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['first_party_office']);
    }

    public function test_the_first_party_name_defaults_when_only_the_office_is_sent(): void
    {
        $agreement = $this->createAgreement(['first_party_office' => 'pune']);

        $this->assertSame('Misumi India Pvt Ltd', $agreement->first_party_name);
        $this->assertSame('Misumi India Pvt Ltd · Pune', $agreement->firstPartyLabel());
    }

    public function test_a_returned_agreement_resubmitted_with_new_parties_keeps_them(): void
    {
        $agreement = $this->createAgreement([
            'first_party_office' => 'pune',
            'second_party' => 'Old Counterparty',
        ]);

        $this->act($this->manager, $agreement, 'return-for-edit', [
            'comments' => 'The second party name is wrong.',
        ])->assertOk();

        Sanctum::actingAs($this->employee);

        // The browser sends the edit as a multipart POST carrying Laravel's method override.
        $this->call(
            'POST',
            '/api/v1/agreements/'.$agreement->id.'/resubmit',
            $this->payload([
                'first_party_office' => 'gurgaon',
                'second_party' => 'New Counterparty Pvt Ltd',
                '_method' => 'PUT',
            ])
        )->assertOk();

        $agreement->refresh();

        $this->assertSame('gurgaon', $agreement->first_party_office);
        $this->assertSame('New Counterparty Pvt Ltd', $agreement->second_party);
        $this->assertSame('Misumi India Pvt Ltd · Gurgaon', $agreement->firstPartyLabel());
        $this->assertSame('pending_manager', $agreement->status);
    }

    public function test_the_pending_approval_email_shows_both_parties(): void
    {
        Mail::fake();

        $this->createAgreement([
            'first_party_office' => 'bangalore',
            'second_party' => 'Acme Supplies Pvt Ltd',
        ]);

        /** @var AgreementPendingApprovalMail $mail */
        $mail = Mail::queued(AgreementPendingApprovalMail::class)->first();

        $this->assertNotNull($mail, 'The manager should receive the pending approval email.');
        $this->assertSame('Misumi India Pvt Ltd · Bangalore', $mail->details['first_party']);
        $this->assertSame('Acme Supplies Pvt Ltd', $mail->details['second_party']);

        $html = view('emails.agreements.pending-approval', [
            'details' => $mail->details,
            'approverName' => 'Priya Nair',
            'stageLabel' => 'Manager',
            'approveUrl' => 'https://example.test/approve',
            'rejectUrl' => 'https://example.test/reject',
            'comments' => null,
            'previousApprover' => null,
        ])->render();

        $this->assertStringContainsString('Misumi India Pvt Ltd · Bangalore', $html);
        $this->assertStringContainsString('Acme Supplies Pvt Ltd', $html);

        $text = view('emails.agreements.pending-approval-text', [
            'details' => $mail->details,
            'approverName' => 'Priya Nair',
            'stageLabel' => 'Manager',
            'approveUrl' => 'https://example.test/approve',
            'rejectUrl' => 'https://example.test/reject',
            'comments' => null,
            'previousApprover' => null,
        ])->render();

        $this->assertStringContainsString('First party: Misumi India Pvt Ltd · Bangalore', $text);
        $this->assertStringContainsString('Second party: Acme Supplies Pvt Ltd', $text);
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