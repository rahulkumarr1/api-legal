<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AgreementStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveAgreementRequest;
use App\Http\Requests\RejectAgreementRequest;
use App\Http\Requests\ReturnForEditRequest;
use App\Http\Requests\StoreAgreementRequest;
use App\Http\Requests\UploadLegalDocumentRequest;
use App\Http\Requests\UploadSignedFileRequest;
use App\Http\Resources\AgreementResource;
use App\Models\Agreement;
use App\Services\AgreementWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgreementController extends Controller
{
    public function __construct(private AgreementWorkflowService $workflow)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = $this->visibleQuery($user, $request)
            ->with($this->relations());

        $this->applyFilters($query, $request);

        $agreements = $query
            ->orderByRaw('submitted_at IS NULL')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        return AgreementResource::collection($agreements);
    }

    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();
        $mine = $this->visibleQuery($user, $request);

        $inbox = $this->inboxQuery($user);

        return response()->json([
            'data' => [
                'my_total' => (clone $mine)->count(),
                'my_pending' => (clone $mine)->whereIn('status', AgreementStatus::pending())->count(),
                'my_approved' => (clone $mine)->where('status', AgreementStatus::APPROVED)->count(),
                'my_rejected' => (clone $mine)->where('status', AgreementStatus::REJECTED)->count(),
                'my_returned' => (clone $mine)->where('status', AgreementStatus::RETURNED_FOR_EDIT)->count(),
                'my_drafts' => (clone $mine)->where('status', AgreementStatus::SAVED_DRAFT)->count(),
                'scope' => $this->resolveScope($user, $request),
                'inbox_pending' => $inbox === null ? 0 : $inbox->count(),
            ],
        ]);
    }

    public function show(Agreement $agreement): JsonResponse
    {
        $this->authorize('view', $agreement);

        $agreement->load($this->relations());

        return response()->json(['data' => new AgreementResource($agreement)]);
    }

    public function store(StoreAgreementRequest $request): JsonResponse
    {
        $this->authorize('create', Agreement::class);

        $agreement = $this->workflow->create(
            $request->user(),
            $request->validated(),
            $request->file('attachment')
        );

        $message = $agreement->status === AgreementStatus::PENDING_DIRECTOR
            ? 'Agreement submitted. Since you hold the manager role, it goes straight to the director.'
            : 'Agreement submitted for manager approval.';

        return response()->json([
            'message' => $message,
            'data' => new AgreementResource($agreement),
        ], 201);
    }

    public function saveDraft(StoreAgreementRequest $request): JsonResponse
    {
        $this->authorize('create', Agreement::class);

        $agreement = $this->workflow->create(
            $request->user(),
            $request->validated(),
            $request->file('attachment'),
            true
        );

        return response()->json([
            'message' => 'Agreement saved as draft.',
            'data' => new AgreementResource($agreement),
        ], 201);
    }

    public function updateDraft(StoreAgreementRequest $request, Agreement $agreement): JsonResponse
    {
        $this->authorize('update', $agreement);

        $agreement = $this->workflow->updateDraft(
            $agreement,
            $request->user(),
            $request->validated(),
            $request->file('attachment')
        );

        return response()->json([
            'message' => 'Draft updated.',
            'data' => new AgreementResource($agreement),
        ]);
    }

    public function submitDraft(StoreAgreementRequest $request, Agreement $agreement): JsonResponse
    {
        $this->authorize('update', $agreement);

        $agreement = $this->workflow->submitDraft(
            $agreement,
            $request->user(),
            $request->validated(),
            $request->file('attachment')
        );

        $message = $agreement->status === AgreementStatus::PENDING_DIRECTOR
            ? 'Draft submitted. Since you hold the manager role, it goes straight to the director.'
            : 'Draft submitted for manager approval.';

        return response()->json([
            'message' => $message,
            'data' => new AgreementResource($agreement),
        ]);
    }

    public function resubmit(StoreAgreementRequest $request, Agreement $agreement): JsonResponse
    {
        $this->authorize('update', $agreement);

        $agreement = $this->workflow->resubmit(
            $agreement,
            $request->user(),
            $request->validated(),
            $request->file('attachment')
        );

        $message = $agreement->status === AgreementStatus::PENDING_DIRECTOR
            ? 'Agreement updated and resubmitted. Since you hold the manager role, it goes straight to the director.'
            : 'Agreement updated and resubmitted for manager approval.';

        return response()->json([
            'message' => $message,
            'data' => new AgreementResource($agreement),
        ]);
    }

    public function approve(ApproveAgreementRequest $request, Agreement $agreement): JsonResponse
    {
        $this->authorize('act', $agreement);

        $agreement = $this->workflow->approve(
            $agreement,
            $request->user(),
            $request->input('comments'),
            $request->input('signature')
        );

        $message = $agreement->status === AgreementStatus::APPROVED
            ? 'Agreement approved. All approval stages are complete.'
            : sprintf(
                'Agreement approved and forwarded to %s.',
                strtolower((string) ($agreement->nextActionLabel() ?? 'the next approver'))
            );

        return response()->json([
            'message' => $message,
            'data' => new AgreementResource($agreement),
        ]);
    }

    public function reject(RejectAgreementRequest $request, Agreement $agreement): JsonResponse
    {
        $this->authorize('act', $agreement);

        $agreement = $this->workflow->reject(
            $agreement,
            $request->user(),
            $request->input('comments')
        );

        return response()->json([
            'message' => 'Agreement rejected and closed.',
            'data' => new AgreementResource($agreement),
        ]);
    }

    public function returnForEdit(ReturnForEditRequest $request, Agreement $agreement): JsonResponse
    {
        $this->authorize('act', $agreement);

        $agreement = $this->workflow->returnForEdit(
            $agreement,
            $request->user(),
            $request->input('comments')
        );

        return response()->json([
            'message' => 'Agreement returned to the submitter for editing.',
            'data' => new AgreementResource($agreement),
        ]);
    }

    public function attachment(Agreement $agreement): StreamedResponse
    {
        return $this->downloadDocument($agreement, 'attachment');
    }

    public function legalDocument(Agreement $agreement): StreamedResponse
    {
        return $this->downloadDocument($agreement, 'legal');
    }

    public function uploadLegalDocument(UploadLegalDocumentRequest $request, Agreement $agreement): JsonResponse
    {
        $this->authorize('uploadLegalDocument', $agreement);

        $agreement = $this->workflow->attachLegalDocument(
            $agreement,
            $request->user(),
            $request->file('legal_document')
        );

        return response()->json([
            'message' => 'Legal review document uploaded.',
            'data' => new AgreementResource($agreement),
        ]);
    }

    public function signedFile(Agreement $agreement): StreamedResponse
    {
        return $this->downloadDocument($agreement, 'signed');
    }

    public function uploadSignedFile(UploadSignedFileRequest $request, Agreement $agreement): JsonResponse
    {
        $this->authorize('uploadSignedFile', $agreement);

        $agreement = $this->workflow->attachSignedFile(
            $agreement,
            $request->user(),
            $request->file('signed_file')
        );

        return response()->json([
            'message' => 'Signed agreement uploaded.',
            'data' => new AgreementResource($agreement),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function relations(): array
    {
        return ['employee', 'manager', 'director', 'approvals.approver'];
    }

    /**
     * Legal, MD and administrators may switch the list to every agreement.
     * Any other role asking for scope=all still gets its own records only.
     */
    private function resolveScope($user, Request $request): string
    {
        $scope = strtolower(trim((string) $request->query('scope', 'mine')));

        if ($scope !== 'all' || ! $user->can('viewAll', Agreement::class)) {
            return 'mine';
        }

        return 'all';
    }

    private function visibleQuery($user, Request $request): Builder
    {
        if ($this->resolveScope($user, $request) === 'mine') {
            return Agreement::query()->where('user_id', $user->id);
        }

        // Another author's draft stays private until it is submitted.
        return Agreement::query()->where(function (Builder $inner) use ($user) {
            $inner->where('user_id', $user->id)
                ->orWhere('status', '!=', AgreementStatus::SAVED_DRAFT);
        });
    }

    private function applyFilters(Builder $query, Request $request): void
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        if ($status !== '') {
            if ($status === 'pending') {
                $query->whereIn('status', AgreementStatus::pending());
            } elseif (in_array($status, AgreementStatus::all(), true)) {
                $query->where('status', $status);
            }
        }

        if ($search !== '') {
            $query->where(function (Builder $inner) use ($search) {
                $inner->where('agreement_no', 'like', '%'.$search.'%')
                    ->orWhere('purpose', 'like', '%'.$search.'%');
            });
        }
    }

    private function perPage(Request $request): int
    {
        return min(max((int) $request->query('per_page', 10), 1), 100);
    }

    private function inboxQuery($user): ?Builder
    {
        $query = Agreement::query()->whereIn('status', AgreementStatus::pending());

        switch ($user->role) {
            case UserRole::MANAGER:
                return $query->where('status', AgreementStatus::PENDING_MANAGER)
                    ->where('manager_id', $user->id);
            case UserRole::DIRECTOR:
                return $query->where('status', AgreementStatus::PENDING_DIRECTOR)
                    ->where('director_id', $user->id);
            case UserRole::LEGAL:
                return $query->where('status', AgreementStatus::PENDING_LEGAL);
            case UserRole::MD:
                return $query->where('status', AgreementStatus::PENDING_MD);
            default:
                return null;
        }
    }

    private function downloadDocument(Agreement $agreement, string $kind): StreamedResponse
    {
        $this->authorize('view', $agreement);

        $disk = (string) config('agreement.disk', 'local');
        $path = $agreement->filePathFor($kind);

        if ($path === null || ! Storage::disk($disk)->exists($path)) {
            abort(404, 'This document does not have an uploaded file.');
        }

        return Storage::disk($disk)->download($path, $agreement->fileNameFor($kind));
    }
}
