<?php

namespace App\Enums;

final class TenureType
{
    public const MONTHLY = 'monthly';

    public const QUARTERLY = 'quarterly';

    public const YEARLY = 'yearly';

    public const ONE_TIME = 'one_time';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [self::MONTHLY, self::QUARTERLY, self::YEARLY, self::ONE_TIME];
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::MONTHLY => 'Monthly',
            self::QUARTERLY => 'Quarterly',
            self::YEARLY => 'Yearly',
            self::ONE_TIME => 'One time',
        ];
    }

    public static function label(?string $type): ?string
    {
        if ($type === null) {
            return null;
        }

        return self::labels()[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return [
            [
                'value' => self::MONTHLY,
                'label' => self::label(self::MONTHLY),
                'description' => 'Renews every calendar month.',
            ],
            [
                'value' => self::QUARTERLY,
                'label' => self::label(self::QUARTERLY),
                'description' => 'A three-month engagement cycle.',
            ],
            [
                'value' => self::YEARLY,
                'label' => self::label(self::YEARLY),
                'description' => 'A standard twelve-month agreement.',
            ],
            [
                'value' => self::ONE_TIME,
                'label' => self::label(self::ONE_TIME),
                'description' => 'A fixed scope with no renewal.',
            ],
        ];
    }
}
