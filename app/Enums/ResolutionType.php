<?php

namespace App\Enums;

enum ResolutionType: string
{
    case Repaired = 'repaired';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Repaired => 'Diperbaiki',
            self::Rejected => 'Ditolak',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Repaired => 'success',
            self::Rejected => 'secondary',
        };
    }
}
