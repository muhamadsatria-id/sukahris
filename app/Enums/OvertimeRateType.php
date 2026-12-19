<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum OvertimeRateType: string implements HasLabel
{
    case Flat = 'flat';
    case Multiplier = 'multiplier';

    public function label(): string
    {
        return match ($this) {
            self::Flat => 'Flat per jam',
            self::Multiplier => 'Kelipatan gaji pokok per jam',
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
