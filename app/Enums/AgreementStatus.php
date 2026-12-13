<?php

namespace App\Enums;

final class AgreementStatus
{
    public const PENDING_MANAGER = 'pending_manager';

    public const PENDING_DIRECTOR = 'pending_director';

    public const PENDING_LEGAL = 'pending_legal';

    public const PENDING_MD = 'pending_md';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const RETURNED_FOR_EDIT = 'returned_for_edit';

    public const SAVED_DRAFT = 'saved_draft';

    /**
     * Linear approval chain.
     *
     * @return array<int, string>
     */
    public static function flow(): array
    {
        return [
            self::PENDING_MANAGER,
            self::PENDING_DIRECTOR,
            self::PENDING_LEGAL,
            self::PENDING_MD,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return array_merge(self::flow(), [
            self::APPROVED,
            self::REJECTED,
            self::RETURNED_FOR_EDIT,
            self::SAVED_DRAFT,
        ]);
    }

    /**
     * @return array<int, string>
     */
    public static function pending(): array
    {
        return self::flow();
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::PENDING_MANAGER => 'Pending manager',
            self::PENDING_DIRECTOR => 'Pending director',
            self::PENDING_LEGAL => 'Pending legal review',
            self::PENDING_MD => 'Pending MD approval',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
            self::RETURNED_FOR_EDIT => 'Returned for edit',
            self::SAVED_DRAFT => 'Saved draft',
        ];
    }

    public static function label(?string $status): ?string
    {
        if ($status === null) {
            return null;
        }

        return self::labels()[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    public static function isPending(?string $status): bool
    {
        return in_array($status, self::pending(), true);
    }

    public static function isFinal(?string $status): bool
    {
        return in_array($status, [self::APPROVED, self::REJECTED], true);
    }

    /**
     * The role that must act at the given stage, mirroring the frontend flow.
     */
    public static function approverRole(?string $status): ?string
    {
        switch ($status) {
            case self::PENDING_MANAGER:
                return UserRole::MANAGER;
            case self::PENDING_DIRECTOR:
                return UserRole::DIRECTOR;
            case self::PENDING_LEGAL:
                return UserRole::LEGAL;
            case self::PENDING_MD:
                return UserRole::MD;
            default:
                return null;
        }
    }

    /**
     * Next stage in the chain; terminal stages return "approved".
     */
    public static function next(?string $status): string
    {
        $flow = self::flow();
        $index = array_search($status, $flow, true);

        if ($index === false || ! isset($flow[$index + 1])) {
            return self::APPROVED;
        }

        return $flow[$index + 1];
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    public static function approvalFlow(): array
    {
        return array_map(static function (string $status): array {
            $role = self::approverRole($status);

            return [
                'value' => $status,
                'label' => self::label($status),
                'role' => $role,
                'role_label' => UserRole::label($role),
            ];
        }, self::flow());
    }
}
