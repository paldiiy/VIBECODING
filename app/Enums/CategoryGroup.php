<?php

namespace App\Enums;

enum CategoryGroup: string
{
    case Gedung = 'Gedung';
    case IT = 'IT';

    public function label(): string
    {
        return $this->value;
    }

    public function badge(): string
    {
        return match ($this) {
            self::Gedung => 'primary',
            self::IT => 'info',
        };
    }
}
