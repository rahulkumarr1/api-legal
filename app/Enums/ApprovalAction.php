<?php

namespace App\Enums;

final class ApprovalAction
{
    public const SUBMITTED = 'submitted';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const RETURNED = 'returned';

    public const RESUBMITTED = 'resubmitted';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::SUBMITTED => 'Submitted',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
            self::RETURNED => 'Returned for edit',
            self::RESUBMITTED => 'Resubmitted',
        ];
    }

    public static function label(?string $action): ?string
    {
        if ($action === null) {
            return null;
        }

        return self::labels()[$action] ?? ucfirst($action);
    }
}
