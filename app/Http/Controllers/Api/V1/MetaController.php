<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AgreementStatus;
use App\Enums\SignatureMode;
use App\Enums\TenureType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class MetaController extends Controller
{
    public function index(): JsonResponse
    {
        $noticeDays = array_map(static function (int $days): array {
            return [
                'value' => (string) $days,
                'label' => $days.' days',
            ];
        }, (array) config('agreement.termination_notice_days', []));

        $legalEmail = User::query()
            ->where('role', UserRole::LEGAL)
            ->where('is_active', true)
            ->orderBy('id')
            ->value('email') ?? (string) config('agreement.legal_email');

        $mdEmail = User::query()
            ->where('role', UserRole::MD)
            ->where('is_active', true)
            ->orderBy('id')
            ->value('email') ?? (string) config('agreement.md_email');

        $firstPartyName = (string) config('agreement.first_party.name', 'Misumi India Pvt Ltd');
        $firstPartyOffices = [];

        foreach ((array) config('agreement.first_party.offices', []) as $value => $label) {
            $firstPartyOffices[] = [
                'value' => (string) $value,
                'label' => (string) $label,
            ];
        }

        return response()->json([
            'data' => [
                'legal_email' => (string) $legalEmail,
                'md_email' => (string) $mdEmail,
                'tenure_types' => TenureType::options(),
                'signature_modes' => SignatureMode::options(),
                'user_roles' => UserRole::options(),
                'termination_notice_days' => $noticeDays,
                'first_party' => [
                    'name' => $firstPartyName,
                    'offices' => $firstPartyOffices,
                ],
                'attachment' => [
                    'mimes' => (array) config('agreement.attachment.mimes', ['pdf', 'docx']),
                    'max_kb' => (int) config('agreement.attachment.max_kb', 10240),
                ],
                'approval_flow' => AgreementStatus::approvalFlow(),
            ],
        ]);
    }
}
