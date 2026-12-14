<?php

namespace App\Enums;

enum Priority: string
{
    case Darurat = 'darurat';
    case Tinggi = 'tinggi';
    case Sedang = 'sedang';
    case Rendah = 'rendah';

    public function label(): string
    {
        return match ($this) {
            self::Darurat => 'Darurat',
            self::Tinggi => 'Tinggi',
            self::Sedang => 'Sedang',
            self::Rendah => 'Rendah',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Darurat => 'danger',
            self::Tinggi => 'warning',
            self::Sedang => 'info',
            self::Rendah => 'secondary',
        };
    }

    /**
     * Usulan target SLA bawaan (jam) bila kebijakan belum ada di database.
     *
     * @return array{response: int, resolution: int}
     */
    public function defaultHours(): array
    {
        return match ($this) {
            self::Darurat => ['response' => 1, 'resolution' => 8],
            self::Tinggi => ['response' => 4, 'resolution' => 24],
            self::Sedang => ['response' => 8, 'resolution' => 72],
            self::Rendah => ['response' => 24, 'resolution' => 120],
        };
    }
}
