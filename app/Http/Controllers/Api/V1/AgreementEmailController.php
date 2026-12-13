<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendAgreementCompletedEmailRequest;
use App\Http\Requests\SendAgreementRejectedEmailRequest;
use App\Services\AgreementMailService;
use Illuminate\Http\JsonResponse;

/**
 * Thin HTTP trigger for the agreement notifications.
 *
 * In normal operation AgreementWorkflowService calls AgreementMailService
 * directly after the final approval or a rejection. These endpoints exist for
 * manual re-sends and for API clients that drive the workflow themselves.
 */
class AgreementEmailController extends Controller
{
    public function __construct(private AgreementMailService $mailService)
    {
    }

    public function completed(SendAgreementCompletedEmailRequest $request): JsonResponse
    {
        $this->mailService->sendCompleted($request->validated());

        return response()->json([
            'message' => 'Completion email queued for delivery.',
        ], 202);
    }

    public function rejected(SendAgreementRejectedEmailRequest $request): JsonResponse
    {
        $data = $request->validated();

        $this->mailService->sendRejected($data, [
            'rejected_by' => $data['rejected_by'],
            'rejected_by_role' => $data['rejected_by_role'] ?? null,
            'comments' => $data['comments'],
            'rejected_at' => $data['rejected_at'] ?? null,
        ]);

        return response()->json([
            'message' => 'Rejection email queued for delivery.',
        ], 202);
    }
}
