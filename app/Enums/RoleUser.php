<?php

namespace App\Enums;

enum RoleUser: string
{
    case ADMIN = 'admin';
    case OPERATOR_BKU = 'operator_bku';
    case PIMPINAN = 'pimpinan';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin',
            self::OPERATOR_BKU => 'Operator BKU',
            self::PIMPINAN => 'Pimpinan',
        };
    }
}