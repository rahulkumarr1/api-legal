<?php

namespace App\Enums;

final class SignatureMode
{
    public const VIRTUAL = 'virtual';

    public const PHYSICAL = 'physical';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [self::VIRTUAL, self::PHYSICAL];
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::VIRTUAL => 'Virtual signature',
            self::PHYSICAL => 'Physical signature',
        ];
    }

    public static function label(?string $mode): ?string
    {
        if ($mode === null) {
            return null;
        }

        return self::labels()[$mode] ?? ucfirst($mode);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return [
            [
                'value' => self::VIRTUAL,
                'label' => self::label(self::VIRTUAL),
                'description' => 'Approvers sign electronically from the portal.',
            ],
            [
                'value' => self::PHYSICAL,
                'label' => self::label(self::PHYSICAL),
                'description' => 'A printed copy is signed and archived by legal.',
            ],
        ];
    }
}
