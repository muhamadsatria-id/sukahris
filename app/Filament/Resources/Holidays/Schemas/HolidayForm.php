<?php

namespace App\Filament\Resources\Holidays\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class HolidayForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('date')
                    ->label('Tanggal')
                    ->required()
                    ->native(false)
                    ->displayFormat('d F Y')
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->label('Nama Hari Libur')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('Contoh: Hari Kemerdekaan RI'),
                Toggle::make('is_national_holiday')
                    ->label('Libur Nasional')
                    ->helperText('Matikan jika ini cuti bersama.')
                    ->default(true),
            ]);
    }
}
