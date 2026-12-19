<?php

namespace App\Filament\Resources\WorkLocations\Schemas;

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

class WorkLocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Lokasi')->columnSpanFull()->columns(2)->schema([
                TextInput::make('name')->label('Nama Lokasi')->required()->maxLength(255),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
                Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull()
                    ->helperText('Terisi otomatis saat Anda memilih titik di peta, bisa diedit manual.'),
            ]),
            Section::make('Titik Lokasi & Radius Absen')
                ->description('Cari alamat atau klik langsung di peta untuk menentukan titik. Geser pin untuk menyesuaikan. Lingkaran biru = radius absen.')
                ->columnSpanFull()->columns(3)->schema([
                    \App\Filament\Forms\Components\MapPicker::make('map')
                        ->latitudeField('latitude')->longitudeField('longitude')
                        ->radiusField('radius_meter')->addressField('address')
                        ->columnSpanFull(),
                    TextInput::make('latitude')->label('Latitude')->required()->numeric()->minValue(-90)->maxValue(90),
                    TextInput::make('longitude')->label('Longitude')->required()->numeric()->minValue(-180)->maxValue(180),
                    TextInput::make('radius_meter')->label('Radius Toleransi')->required()->numeric()->minValue(10)->default(100)
                        ->suffix('meter')->helperText('Karyawan WFO harus berada dalam radius ini saat absen.'),
                ]),
        ]);
    }
}
