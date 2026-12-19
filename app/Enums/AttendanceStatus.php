<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AttendanceStatus: string implements HasLabel
{
    case Present = 'present';
    case Late = 'late';
    case Absent = 'absent';
    case Leave = 'leave';
    case Holiday = 'holiday';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Late => 'Telat',
            self::Absent => 'Alpa',
            self::Leave => 'Izin/Cuti',
            self::Holiday => 'Libur',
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
