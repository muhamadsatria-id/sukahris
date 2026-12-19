<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Kalender extends Page
{
    protected string $view = 'filament.pages.kalender';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Kepegawaian';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Kalender Karyawan';

    protected static ?string $title = 'Kalender Karyawan';

    protected static ?string $slug = 'kalender';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('calendar.view');
    }
}
