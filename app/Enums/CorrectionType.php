<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CorrectionType: string implements HasLabel
{
    case MissedCheckIn = 'missed_check_in';
    case MissedCheckOut = 'missed_check_out';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::MissedCheckIn => 'Lupa Masuk',
            self::MissedCheckOut => 'Lupa Pulang',
            self::Both => 'Keduanya',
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
