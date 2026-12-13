<?php

namespace App\Policies;

use App\Enums\AgreementStatus;
use App\Enums\UserRole;
use App\Models\Agreement;
use App\Models\User;

class AgreementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Agreement $agreement): bool
    {
        // A saved draft is private to its author until it is submitted.
        if ($agreement->status === AgreementStatus::SAVED_DRAFT) {
            return (int) $agreement->user_id === (int) $user->id;
        }

        if ($user->isAdmin() || (int) $agreement->user_id === (int) $user->id) {
            return true;
        }

        if ((int) $agreement->manager_id === (int) $user->id
            || (int) $agreement->director_id === (int) $user->id) {
            return true;
        }

        return in_array($user->role, [UserRole::LEGAL, UserRole::MD], true);
    }

    public function viewAll(User $user): bool
    {
        // Legal oversight, the managing director and administrators see the whole register.
        return $user->is_active
            && ($user->isAdmin() || in_array($user->role, [UserRole::LEGAL, UserRole::MD], true));
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, Agreement $agreement): bool
    {
        return $agreement->canBeEditedBy($user);
    }

    public function act(User $user, Agreement $agreement): bool
    {
        return ! $agreement->isFinal() && $agreement->canBeActedOnBy($user);
    }

    public function uploadLegalDocument(User $user, Agreement $agreement): bool
    {
        return $user->role === UserRole::LEGAL
            && $agreement->status === AgreementStatus::PENDING_LEGAL;
    }

    public function uploadSignedFile(User $user, Agreement $agreement): bool
    {
        return ($user->role === UserRole::LEGAL || $user->isAdmin())
            && $agreement->status === AgreementStatus::APPROVED;
    }

    public function manageUsers(User $user): bool
    {
        return $user->isAdmin();
    }
}
