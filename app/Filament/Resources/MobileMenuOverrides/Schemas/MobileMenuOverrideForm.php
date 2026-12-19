<?php

namespace App\Filament\Resources\MobileMenuOverrides\Schemas;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class MobileMenuOverrideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Menu Aplikasi Mobile yang Disembunyikan')
                ->description('Centang menu yang ingin DISEMBUNYIKAN untuk karyawan ini. Menu yang tidak dicentang mengikuti Pengaturan Aplikasi Mobile (global).')
                ->columnSpanFull()->schema([
                    TextInput::make('full_name')->label('Karyawan')->disabled()->dehydrated(false),
                    CheckboxList::make('mobile_menu_overrides')->hiddenLabel()
                        ->options(\App\Support\MobileMenu::options())->columns(3)->bulkToggleable(),
                ]),
        ]);
    }
}
