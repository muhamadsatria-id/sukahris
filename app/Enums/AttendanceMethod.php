<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AttendanceMethod: string implements HasLabel
{
    case Manual = 'manual';
    case AutoRadius = 'auto_radius';
    case AdminCorrection = 'admin_correction';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::AutoRadius => 'Auto-Radius',
            self::AdminCorrection => 'Susulan Admin',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }

    /** @return array<string, string> value => label (siap dipakai di Select/Radio Filament) */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
