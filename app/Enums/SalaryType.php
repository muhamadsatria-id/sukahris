<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum SalaryType: string implements HasLabel
{
    case Hourly = 'hourly';
    case Daily = 'daily';
    case Monthly = 'monthly';

    public function label(): string
    {
        return match ($this) {
            self::Hourly => 'Per Jam',
            self::Daily => 'Harian',
            self::Monthly => 'Bulanan',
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
