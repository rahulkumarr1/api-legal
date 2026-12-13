<?php

namespace App\Enums;

final class UserRole
{
    public const EMPLOYEE = 'employee';

    public const MANAGER = 'manager';

    public const DIRECTOR = 'director';

    public const LEGAL = 'legal';

    public const MD = 'md';

    public const ADMIN = 'admin';

    public const SUPER_ADMIN = 'super_admin';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::EMPLOYEE,
            self::MANAGER,
            self::DIRECTOR,
            self::LEGAL,
            self::MD,
            self::ADMIN,
            self::SUPER_ADMIN,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::EMPLOYEE => 'Employee',
            self::MANAGER => 'Manager',
            self::DIRECTOR => 'Director',
            self::LEGAL => 'Legal',
            self::MD => 'Managing Director',
            self::ADMIN => 'Administrator',
            self::SUPER_ADMIN => 'Super Administrator',
        ];
    }

    public static function label(?string $role): ?string
    {
        if ($role === null) {
            return null;
        }

        return self::labels()[$role] ?? ucfirst($role);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(static function (string $role): array {
            return ['value' => $role, 'label' => self::label($role)];
        }, self::all());
    }

    public static function isApprover(?string $role): bool
    {
        return in_array($role, [self::MANAGER, self::DIRECTOR, self::LEGAL, self::MD], true);
    }
}
