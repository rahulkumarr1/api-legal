<?php

namespace App\Http\Controllers\Web;

use App\Enums\SignatureMode;
use App\Http\Controllers\Controller;
use App\Models\Agreement;
use App\Models\User;
use App\Services\AgreementWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AgreementEmailActionController extends Controller
{
    public function show(Request $request, Agreement $agreement): View
    {
        $action = $this->resolveAction($request);
        $user = $this->resolveUser($request);
        $agreement->loadMissing(['employee', 'manager', 'director']);

        if (! $agreement->canBeActedOnBy($user)) {
            return view('emails.agreements.action-result', [
                'success' => false,
                'title' => 'Action Not Available',
                'message' => 'This agreement is no longer waiting for your approval.',
                'agreement' => $agreement,
            ]);
        }

        $submitUrl = URL::temporarySignedRoute(
            'agreements.email-action.submit',
            now()->addHours(2),
            [
                'agreement' => $agreement->id,
                'user' => $user->id,
                'action' => $action,
            ]
        );

        return view('emails.agreements.action-form', [
            'agreement' => $agreement,
            'user' => $user,
            'action' => $action,
            'requiresSignature' => $action === 'approve' && $agreement->signature_mode === SignatureMode::VIRTUAL,
            'submitUrl' => $submitUrl,
            'errorMessage' => null,
        ]);
    }

    public function submit(Request $request, Agreement $agreement, AgreementWorkflowService $workflow): View
    {
        $action = $this->resolveAction($request);
        $user = $this->resolveUser($request);
        $agreement->loadMissing(['employee', 'manager', 'director']);

        try {
            if ($action === 'approve') {
                $workflow->approve(
                    $agreement,
                    $user,
                    $request->input('comments'),
                    $request->input('signature')
                );

                return view('emails.agreements.action-result', [
                    'success' => true,
                    'title' => 'Agreement Approved',
                    'message' => "You have approved agreement {$agreement->agreement_no}.",
                    'agreement' => $agreement->fresh(),
                ]);
            }

            $workflow->reject(
                $agreement,
                $user,
                $request->input('comments')
            );

            return view('emails.agreements.action-result', [
                'success' => true,
                'title' => 'Agreement Rejected',
                'message' => "You have rejected agreement {$agreement->agreement_no}.",
                'agreement' => $agreement->fresh(),
            ]);
        } catch (ValidationException $exception) {
            $firstError = collect($exception->errors())->flatten()->first() ?? 'Unable to process your request.';

            $submitUrl = URL::temporarySignedRoute(
                'agreements.email-action.submit',
                now()->addHours(2),
                [
                    'agreement' => $agreement->id,
                    'user' => $user->id,
                    'action' => $action,
                ]
            );

            return view('emails.agreements.action-form', [
                'agreement' => $agreement,
                'user' => $user,
                'action' => $action,
                'requiresSignature' => $action === 'approve' && $agreement->signature_mode === SignatureMode::VIRTUAL,
                'submitUrl' => $submitUrl,
                'errorMessage' => $firstError,
            ]);
        }
    }

    private function resolveAction(Request $request): string
    {
        $action = strtolower((string) $request->query('action', $request->input('action', '')));
        if (! in_array($action, ['approve', 'reject'], true)) {
            abort(400, 'Invalid email action.');
        }

        return $action;
    }

    private function resolveUser(Request $request): User
    {
        $userId = (int) $request->query('user', $request->input('user', 0));
        $user = User::query()->whereKey($userId)->where('is_active', true)->first();

        if (! $user) {
            abort(403, 'Approver account not found or inactive.');
        }

        return $user;
    }
}
