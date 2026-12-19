<?php

namespace App\Filament\Resources\WorkLocations\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkLocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Lokasi')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lokasi')
                            ->required()
                            ->maxLength(255),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->inline(false),
                        Textarea::make('address')
                            ->label('Alamat')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                Section::make('Koordinat & Radius Absen')
                    ->description('Tips: buka Google Maps, klik kanan pada titik lokasi, lalu salin angka koordinatnya.')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextInput::make('latitude')
                            ->label('Latitude')
                            ->required()
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90)
                            ->placeholder('-6.2088000'),
                        TextInput::make('longitude')
                            ->label('Longitude')
                            ->required()
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180)
                            ->placeholder('106.8456000'),
                        TextInput::make('radius_meter')
                            ->label('Radius Toleransi')
                            ->required()
                            ->numeric()
                            ->minValue(10)
                            ->default(100)
                            ->suffix('meter')
                            ->helperText('Karyawan WFO harus berada dalam radius ini saat absen.'),
                    ]),
            ]);
    }
}
