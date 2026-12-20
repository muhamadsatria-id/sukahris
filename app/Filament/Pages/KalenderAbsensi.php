<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class KalenderAbsensi extends Page
{
    protected string $view = 'filament.pages.kalender-absensi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static string|UnitEnum|null $navigationGroup = 'Kepegawaian';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Kalender Absensi';

    protected static ?string $title = 'Kalender Absensi Karyawan';

    protected static ?string $slug = 'kalender-absensi';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('attendances.view');
    }
}
