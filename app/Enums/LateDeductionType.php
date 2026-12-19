<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum LateDeductionType: string implements HasLabel
{
    case None = 'none';
    case FlatPerEvent = 'flat_per_event';
    case PerMinute = 'per_minute';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Tidak dipotong',
            self::FlatPerEvent => 'Nominal flat per kejadian',
            self::PerMinute => 'Per menit',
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
