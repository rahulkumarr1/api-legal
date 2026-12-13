<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AgreementStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\AgreementResource;
use App\Models\Agreement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApprovalController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = Agreement::query()
            ->with(['employee', 'manager', 'director', 'approvals.approver'])
            ->whereIn('status', AgreementStatus::pending());

        switch ($user->role) {
            case UserRole::MANAGER:
                $query->where('status', AgreementStatus::PENDING_MANAGER)
                    ->where('manager_id', $user->id);
                break;
            case UserRole::DIRECTOR:
                $query->where('status', AgreementStatus::PENDING_DIRECTOR)
                    ->where('director_id', $user->id);
                break;
            case UserRole::LEGAL:
                $query->where('status', AgreementStatus::PENDING_LEGAL);
                break;
            case UserRole::MD:
                $query->where('status', AgreementStatus::PENDING_MD);
                break;
            default:
                $query->whereRaw('1 = 0');
                break;
        }

        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $query->where(function (Builder $inner) use ($search) {
                $inner->where('agreement_no', 'like', '%'.$search.'%')
                    ->orWhere('purpose', 'like', '%'.$search.'%');
            });
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);

        $agreements = $query
            ->orderByRaw('submitted_at IS NULL')
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->paginate($perPage);

        return AgreementResource::collection($agreements);
    }
}
