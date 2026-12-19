<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ApprovalModule: string implements HasLabel
{
    case All = 'all';
    case Leave = 'leave';
    case Overtime = 'overtime';
    case AttendanceCorrection = 'attendance_correction';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Semua',
            self::Leave => 'Izin/Cuti',
            self::Overtime => 'Lembur',
            self::AttendanceCorrection => 'Absen Susulan',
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
