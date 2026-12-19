<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum EmploymentStatus: string implements HasLabel
{
    case Permanent = 'permanent';
    case Contract = 'contract';
    case Probation = 'probation';
    case Daily = 'daily';
    case Intern = 'intern';

    public function label(): string
    {
        return match ($this) {
            self::Permanent => 'Tetap',
            self::Contract => 'Kontrak',
            self::Probation => 'Probation',
            self::Daily => 'Harian Lepas',
            self::Intern => 'Magang',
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
