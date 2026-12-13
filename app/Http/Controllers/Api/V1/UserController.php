<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Agreement;
use App\Models\AgreementApproval;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->requireAdmin($request);

        $query = User::query()->with('manager');

        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $query->where(function (Builder $inner) use ($search) {
                $inner->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('employee_code', 'like', '%'.$search.'%')
                    ->orWhere('department', 'like', '%'.$search.'%');
            });
        }

        $role = trim((string) $request->query('role', ''));

        if ($role !== '' && in_array($role, UserRole::all(), true)) {
            $query->where('role', $role);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);

        return UserResource::collection(
            $query->orderBy('name')->paginate($perPage)
        );
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $this->requireAdmin($request);

        $user->load('manager');

        return response()->json(['data' => new UserResource($user)]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $actor = $request->user();
        $this->requireAdmin($request);

        $data = $request->validated();
        $this->guardRoleAssignment($actor, $data['role']);

        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $request->boolean('is_active', true);

        $user = User::create($data)->load('manager');

        return response()->json([
            'message' => 'User created successfully.',
            'data' => new UserResource($user),
        ], 201);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $actor = $request->user();
        $this->requireAdmin($request);
        $this->guardCanManage($actor, $user);

        $data = $request->validated();
        $this->guardRoleAssignment($actor, $data['role']);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $data['is_active'] = $request->boolean('is_active', $user->is_active);

        $this->guardLastSuperAdmin(
            $user,
            $data['role'] === UserRole::SUPER_ADMIN && $data['is_active']
        );

        $user->fill($data);
        $user->save();
        $user->load('manager');

        return response()->json([
            'message' => 'User updated successfully.',
            'data' => new UserResource($user),
        ]);
    }

    /**
     * Transfer every agreement owned by the given user to another active user.
     *
     * Used when an employee leaves: the receiving employee becomes the owner,
     * so renewal reminders and other workflow notifications reach them.
     */
    public function transferAgreements(Request $request, User $user): JsonResponse
    {
        $this->requireAdmin($request);

        $data = $request->validate([
            'target_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $target = User::findOrFail($data['target_user_id']);

        if ((int) $target->id === (int) $user->id) {
            throw ValidationException::withMessages([
                'target_user_id' => 'Choose a different employee to receive the agreements.',
            ]);
        }

        if (! $target->is_active) {
            throw ValidationException::withMessages([
                'target_user_id' => 'The receiving employee must be active.',
            ]);
        }

        $transferred = 0;

        Agreement::query()
            ->where('user_id', $user->id)
            ->get()
            ->each(function (Agreement $agreement) use ($target, &$transferred) {
                if ($agreement->transferOwnership((int) $target->id)) {
                    $transferred++;
                }
            });

        return response()->json([
            'message' => sprintf(
                '%d agreement(s) transferred from %s to %s.',
                $transferred,
                $user->name,
                $target->name,
            ),
            'data' => [
                'transferred' => $transferred,
                'target_user_id' => (int) $target->id,
            ],
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        $this->requireAdmin($request);

        if ((int) $user->id === (int) $actor->id) {
            throw ValidationException::withMessages([
                'user' => 'You cannot delete your own account.',
            ]);
        }

        $this->guardCanManage($actor, $user);
        $this->guardLastSuperAdmin($user, false);

        $referenced = Agreement::query()
            ->where('user_id', $user->id)
            ->orWhere('manager_id', $user->id)
            ->orWhere('director_id', $user->id)
            ->exists()
            || AgreementApproval::query()->where('approver_id', $user->id)->exists()
            || User::query()->where('manager_id', $user->id)->exists();

        if ($referenced) {
            throw ValidationException::withMessages([
                'user' => 'This user is referenced by agreements, approvals or other users. Deactivate them instead.',
            ]);
        }

        $user->delete();

        return response()->json(['message' => 'User deleted successfully.']);
    }

    private function requireAdmin(Request $request): void
    {
        if (! $request->user() || ! $request->user()->isAdmin()) {
            abort(403, 'Only administrators can manage users.');
        }
    }

    private function guardCanManage(User $actor, User $target): void
    {
        if (! $actor->canManageUser($target)) {
            abort(403, 'Only a super administrator can manage administrator accounts.');
        }
    }

    private function guardRoleAssignment(User $actor, ?string $role): void
    {
        if (! $actor->canAssignRole($role)) {
            throw ValidationException::withMessages([
                'role' => 'Only a super administrator can assign administrator roles.',
            ]);
        }
    }

    private function guardLastSuperAdmin(User $target, bool $willRemainActiveSuperAdmin): void
    {
        if ($target->role !== UserRole::SUPER_ADMIN || $willRemainActiveSuperAdmin) {
            return;
        }

        $otherActiveSuperAdmins = User::query()
            ->where('role', UserRole::SUPER_ADMIN)
            ->where('is_active', true)
            ->whereKeyNot($target->id)
            ->exists();

        if (! $otherActiveSuperAdmins) {
            throw ValidationException::withMessages([
                'role' => 'At least one active super administrator must remain.',
            ]);
        }
    }
}
