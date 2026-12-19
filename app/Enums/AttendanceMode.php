<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AttendanceMode: string implements HasLabel
{
    case Wfo = 'wfo';
    case Flexible = 'flexible';

    public function label(): string
    {
        return match ($this) {
            self::Wfo => 'Terkunci di Lokasi Kerja (WFO)',
            self::Flexible => 'Fleksibel / WFH / Sales Lapangan',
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
