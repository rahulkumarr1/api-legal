<?php

namespace Database\Seeders;

use App\Enums\AgreementStatus;
use App\Enums\ApprovalAction;
use App\Enums\SignatureMode;
use App\Enums\TenureType;
use App\Enums\UserRole;
use App\Models\Agreement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class AgreementSeeder extends Seeder
{
    /**
     * Seed demo agreements covering every stage of the approval chain.
     *
     * Each agreement uses a fixed agreement number, so re-running the seeder
     * updates the demo rows instead of creating duplicates.
     *
     * @return void
     */
    public function run()
    {
        $users = [
            UserRole::EMPLOYEE => User::where('email', 'employee@example.com')->firstOrFail(),
            UserRole::MANAGER => User::where('email', 'manager@example.com')->firstOrFail(),
            UserRole::DIRECTOR => User::where('email', 'director@example.com')->firstOrFail(),
            UserRole::LEGAL => User::where('email', 'legal@example.com')->firstOrFail(),
            UserRole::MD => User::where('email', 'md@example.com')->firstOrFail(),
        ];

        $employee = $users[UserRole::EMPLOYEE];
        $manager = $users[UserRole::MANAGER];
        $director = $users[UserRole::DIRECTOR];

        $base = [
            'user_id' => $employee->id,
            'manager_id' => $manager->id,
            'director_id' => $director->id,
            'legal_email' => (string) config('agreement.legal_email'),
            'md_email' => (string) config('agreement.md_email'),
            'signature_mode' => SignatureMode::VIRTUAL,
            'tenure_start' => '2026-01-01',
            'tenure_end' => '2026-12-31',
            'termination_notice_days' => 30,
        ];

        $definitions = [
            // Waiting on the manager's inbox.
            [
                'agreement_no' => 'AGR-2026-9001',
                'created_days_ago' => 3,
                'attributes' => array_merge($base, [
                    'status' => AgreementStatus::PENDING_MANAGER,
                    'vendor_name' => 'Northwind Facility Services',
                    'vendor_email' => 'contracts@northwind-facility.test',
                    'purpose' => 'Annual housekeeping and facility maintenance contract for the Pune office.',
                    'tenure_start' => '2026-01-01',
                    'tenure_end' => '2026-12-31',
                    'termination_notice_days' => 60,
                    'submitted_at' => now()->subDays(2),
                ]),
                'approvals' => [
                    ['actor' => UserRole::EMPLOYEE, 'action' => ApprovalAction::SUBMITTED, 'days_ago' => 2,
                        'comments' => 'Agreement submitted for approval.'],
                ],
            ],

            // Waiting on the director after manager approval.
            [
                'agreement_no' => 'AGR-2026-9002',
                'created_days_ago' => 6,
                'attributes' => array_merge($base, [
                    'status' => AgreementStatus::PENDING_DIRECTOR,
                    'vendor_name' => 'BluePeak Logistics',
                    'vendor_email' => 'accounts@bluepeak-logistics.test',
                    'purpose' => 'Warehousing and inbound transportation support for the western region.',
                    'tenure_start' => '2026-02-01',
                    'tenure_end' => '2027-01-31',
                    'termination_notice_days' => 30,
                    'signature_mode' => SignatureMode::PHYSICAL,
                    'submitted_at' => now()->subDays(5),
                ]),
                'approvals' => [
                    ['actor' => UserRole::EMPLOYEE, 'action' => ApprovalAction::SUBMITTED, 'days_ago' => 5,
                        'comments' => 'Agreement submitted for approval.'],
                    ['actor' => UserRole::MANAGER, 'action' => ApprovalAction::APPROVED, 'days_ago' => 3,
                        'comments' => 'Commercials verified; forwarding for director approval.',
                        'signature' => 'Priya Nair'],
                ],
            ],

            // Waiting on the legal team.
            [
                'agreement_no' => 'AGR-2026-9003',
                'created_days_ago' => 10,
                'attributes' => array_merge($base, [
                    'status' => AgreementStatus::PENDING_LEGAL,
                    'vendor_name' => 'Vertex Software Solutions',
                    'vendor_email' => 'legal@vertex-software.test',
                    'purpose' => 'Annual subscription for the finance and procurement SaaS platform.',
                    'tenure_start' => '2026-03-01',
                    'tenure_end' => '2027-02-28',
                    'termination_notice_days' => 30,
                    'submitted_at' => now()->subDays(9),
                ]),
                'approvals' => [
                    ['actor' => UserRole::EMPLOYEE, 'action' => ApprovalAction::SUBMITTED, 'days_ago' => 9,
                        'comments' => 'Agreement submitted for approval.'],
                    ['actor' => UserRole::MANAGER, 'action' => ApprovalAction::APPROVED, 'days_ago' => 7,
                        'comments' => 'Budget approved for the current financial year.',
                        'signature' => 'Priya Nair'],
                    ['actor' => UserRole::DIRECTOR, 'action' => ApprovalAction::APPROVED, 'days_ago' => 5,
                        'comments' => 'Approved. Legal to review the data-processing clauses.',
                        'signature' => 'Rohan Desai'],
                ],
                'documents' => [
                    'attachment' => 'Vertex-Software-Subscription.pdf',
                ],
            ],

            // Waiting on the Managing Director.
            [
                'agreement_no' => 'AGR-2026-9004',
                'created_days_ago' => 13,
                'attributes' => array_merge($base, [
                    'status' => AgreementStatus::PENDING_MD,
                    'vendor_name' => 'Skyline Marketing LLP',
                    'vendor_email' => 'hello@skylinemarketing.test',
                    'purpose' => 'Brand campaign retainer covering creative, media buying and reporting.',
                    'tenure_start' => '2026-01-15',
                    'tenure_end' => '2026-07-14',
                    'termination_notice_days' => 15,
                    'submitted_at' => now()->subDays(12),
                ]),
                'approvals' => [
                    ['actor' => UserRole::EMPLOYEE, 'action' => ApprovalAction::SUBMITTED, 'days_ago' => 12,
                        'comments' => 'Agreement submitted for approval.'],
                    ['actor' => UserRole::MANAGER, 'action' => ApprovalAction::APPROVED, 'days_ago' => 10,
                        'comments' => 'Scope and milestones confirmed with the marketing team.',
                        'signature' => 'Priya Nair'],
                    ['actor' => UserRole::DIRECTOR, 'action' => ApprovalAction::APPROVED, 'days_ago' => 8,
                        'comments' => 'Approved within the marketing budget.',
                        'signature' => 'Rohan Desai'],
                    ['actor' => UserRole::LEGAL, 'action' => ApprovalAction::APPROVED, 'days_ago' => 4,
                        'comments' => 'Clauses reviewed; liability is capped at the contract value.',
                        'signature' => 'Meera Iyer'],
                ],
                'documents' => [
                    'attachment' => 'Skyline-Marketing-Retainer.pdf',
                    'legal' => 'Skyline-Legal-Review.pdf',
                ],
            ],

            // Fully approved, with the signed copy archived.
            [
                'agreement_no' => 'AGR-2026-9005',
                'created_days_ago' => 21,
                'attributes' => array_merge($base, [
                    'status' => AgreementStatus::APPROVED,
                    'vendor_name' => 'Everest Office Supplies',
                    'vendor_email' => 'sales@everest-office.test',
                    'purpose' => 'Quarterly stationery and pantry supplies for all office locations.',
                    'tenure_type' => TenureType::QUARTERLY,
                    'tenure_start' => null,
                    'tenure_end' => null,
                    'termination_notice_days' => 30,
                    'signature_mode' => SignatureMode::PHYSICAL,
                    'submitted_at' => now()->subDays(20),
                    'completed_at' => now()->subDays(12),
                ]),
                'approvals' => [
                    ['actor' => UserRole::EMPLOYEE, 'action' => ApprovalAction::SUBMITTED, 'days_ago' => 20,
                        'comments' => 'Agreement submitted for approval.'],
                    ['actor' => UserRole::MANAGER, 'action' => ApprovalAction::APPROVED, 'days_ago' => 18,
                        'comments' => 'Rates match the negotiated price list.',
                        'signature' => 'Priya Nair'],
                    ['actor' => UserRole::DIRECTOR, 'action' => ApprovalAction::APPROVED, 'days_ago' => 16,
                        'comments' => 'Approved.',
                        'signature' => 'Rohan Desai'],
                    ['actor' => UserRole::LEGAL, 'action' => ApprovalAction::APPROVED, 'days_ago' => 14,
                        'comments' => 'Standard supply terms accepted without changes.',
                        'signature' => 'Meera Iyer'],
                    ['actor' => UserRole::MD, 'action' => ApprovalAction::APPROVED, 'days_ago' => 12,
                        'comments' => 'Final approval granted.',
                        'signature' => 'Vikram Shah'],
                ],
                'documents' => [
                    'attachment' => 'Everest-Office-Supplies-Agreement.pdf',
                    'legal' => 'Everest-Legal-Review.pdf',
                    'signed' => 'Everest-Signed-Agreement.pdf',
                ],
            ],

            // Rejected by the manager.
            [
                'agreement_no' => 'AGR-2026-9006',
                'created_days_ago' => 16,
                'attributes' => array_merge($base, [
                    'status' => AgreementStatus::REJECTED,
                    'vendor_name' => 'Zenith Catering Services',
                    'vendor_email' => 'events@zenith-catering.test',
                    'purpose' => 'Annual cafeteria and event catering contract.',
                    'tenure_start' => '2026-01-01',
                    'tenure_end' => '2026-12-31',
                    'termination_notice_days' => 45,
                    'submitted_at' => now()->subDays(15),
                    'rejected_at' => now()->subDays(13),
                ]),
                'approvals' => [
                    ['actor' => UserRole::EMPLOYEE, 'action' => ApprovalAction::SUBMITTED, 'days_ago' => 15,
                        'comments' => 'Agreement submitted for approval.'],
                    ['actor' => UserRole::MANAGER, 'action' => ApprovalAction::REJECTED, 'days_ago' => 13,
                        'comments' => 'Vendor GST certificate is missing and the per-plate pricing is above the approved budget.'],
                ],
            ],

            // Returned by the director for corrections.
            [
                'agreement_no' => 'AGR-2026-9007',
                'created_days_ago' => 7,
                'attributes' => array_merge($base, [
                    'status' => AgreementStatus::RETURNED_FOR_EDIT,
                    'vendor_name' => 'Orbit Security Systems',
                    'vendor_email' => 'operations@orbit-security.test',
                    'purpose' => 'Annual manned guarding and CCTV maintenance for the corporate office.',
                    'tenure_start' => '2026-04-01',
                    'tenure_end' => '2027-03-31',
                    'termination_notice_days' => 30,
                    'submitted_at' => now()->subDays(6),
                ]),
                'approvals' => [
                    ['actor' => UserRole::EMPLOYEE, 'action' => ApprovalAction::SUBMITTED, 'days_ago' => 6,
                        'comments' => 'Agreement submitted for approval.'],
                    ['actor' => UserRole::MANAGER, 'action' => ApprovalAction::APPROVED, 'days_ago' => 4,
                        'comments' => 'Team strength and shift roster verified.',
                        'signature' => 'Priya Nair'],
                    ['actor' => UserRole::DIRECTOR, 'action' => ApprovalAction::RETURNED, 'days_ago' => 2,
                        'comments' => 'Please attach the revised scope of work and correct the notice period to 60 days.'],
                ],
                'documents' => [
                    'attachment' => 'Orbit-Security-Scope.pdf',
                ],
            ],

            // Private draft that has not been submitted yet.
            [
                'agreement_no' => 'AGR-2026-9008',
                'created_days_ago' => 1,
                'attributes' => array_merge($base, [
                    'status' => AgreementStatus::SAVED_DRAFT,
                    'vendor_name' => 'Helios Print House',
                    'vendor_email' => 'orders@heliosprint.test',
                    'purpose' => 'One-time print production for the annual report and conference collateral.',
                    'tenure_type' => TenureType::ONE_TIME,
                    'tenure_start' => null,
                    'tenure_end' => null,
                    'termination_notice_days' => 15,
                    'submitted_at' => null,
                ]),
                'approvals' => [],
            ],

            // Raised by the manager, so it starts at the director stage.
            [
                'agreement_no' => 'AGR-2026-9009',
                'created_days_ago' => 2,
                'attributes' => array_merge($base, [
                    'user_id' => $manager->id,
                    'manager_id' => $manager->id,
                    'status' => AgreementStatus::PENDING_DIRECTOR,
                    'vendor_name' => 'Crestline Consulting',
                    'vendor_email' => 'engagements@crestline.test',
                    'purpose' => 'Operations process audit and cost optimisation study for the current quarter.',
                    'tenure_start' => '2026-02-15',
                    'tenure_end' => '2026-05-14',
                    'termination_notice_days' => 30,
                    'submitted_at' => now()->subDay(),
                ]),
                'approvals' => [
                    ['actor' => UserRole::MANAGER, 'action' => ApprovalAction::SUBMITTED, 'days_ago' => 1,
                        'comments' => 'Agreement submitted for approval.'],
                ],
            ],
        ];

        foreach ($definitions as $definition) {
            $this->seedAgreement($definition, $users);
        }
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, User>  $users
     */
    private function seedAgreement(array $definition, array $users): void
    {
        $agreement = Agreement::updateOrCreate(
            ['agreement_no' => $definition['agreement_no']],
            $definition['attributes']
        );

        $agreement->forceFill([
            'created_at' => now()->subDays((int) $definition['created_days_ago']),
            'updated_at' => now(),
        ])->save();

        $agreement->approvals()->delete();

        foreach ($definition['approvals'] as $approval) {
            $actor = $users[$approval['actor']];

            $agreement->approvals()->create([
                'approver_id' => $actor->id,
                'role' => $actor->role,
                'action' => $approval['action'],
                'comments' => $approval['comments'] ?? null,
                'signature' => $approval['signature'] ?? null,
                'acted_at' => now()->subDays((int) $approval['days_ago']),
            ]);
        }

        $this->seedDocuments($agreement, $definition['documents'] ?? []);
    }

    /**
     * Write small placeholder PDFs so the download links work in the demo.
     *
     * @param  array<string, string>  $documents
     */
    private function seedDocuments(Agreement $agreement, array $documents): void
    {
        if ($documents === []) {
            return;
        }

        $disk = (string) config('agreement.disk', 'local');

        foreach ($documents as $kind => $fileName) {
            [$pathColumn, $nameColumn, $sizeColumn] = match ($kind) {
                'legal' => ['legal_document_path', 'legal_document_name', 'legal_document_size'],
                'signed' => ['signed_file_path', 'signed_file_name', 'signed_file_size'],
                default => ['attachment_path', 'attachment_name', 'attachment_size'],
            };

            $path = sprintf('agreements/%d/demo-%s.pdf', $agreement->id, $kind);
            $contents = $this->placeholderPdf($fileName);

            Storage::disk($disk)->put($path, $contents);

            $agreement->forceFill([
                $pathColumn => $path,
                $nameColumn => $fileName,
                $sizeColumn => strlen($contents),
            ])->save();
        }
    }

    /**
     * Build a minimal, valid single-page PDF so the file opens in a viewer.
     */
    private function placeholderPdf(string $title): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $title);
        $content = "BT /F1 16 Tf 72 780 Td ({$text}) Tj ET";
        $content .= "\nBT /F1 11 Tf 72 750 Td (Sample document generated by the demo seeder.) Tj ET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] '
                .'/Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            "<< /Length ".strlen($content)." >>\nstream\n{$content}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $size = count($objects) + 1;

        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
