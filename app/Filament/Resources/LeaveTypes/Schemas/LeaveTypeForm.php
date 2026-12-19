<?php

namespace App\Filament\Resources\LeaveTypes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeaveTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Jenis Izin / Cuti')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Cuti Tahunan')
                            ->columnSpanFull(),
                        Toggle::make('deduct_annual_quota')
                            ->label('Potong Kuota Cuti Tahunan')
                            ->helperText('Jika aktif, pengajuan ini mengurangi jatah cuti tahunan karyawan.')
                            ->inline(false),
                        Toggle::make('is_paid')
                            ->label('Tetap Dibayar')
                            ->helperText('Jika nonaktif, gaji harian dipotong pada hari tidak masuk.')
                            ->default(true)
                            ->inline(false),
                        Toggle::make('require_attachment')
                            ->label('Wajib Lampiran')
                            ->helperText('Wajib upload foto / surat dokter.')
                            ->inline(false),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('Batas Pengajuan')
                    ->description('Kosongkan jika tidak ada batasan.')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextInput::make('max_days_per_request')
                            ->label('Maks. Hari per Pengajuan')
                            ->numeric()
                            ->minValue(1)
                            ->suffix('hari')
                            ->helperText('Contoh: sakit tanpa surat dokter maks 1 hari.'),
                        TextInput::make('min_days_before_annual_leave')
                            ->label('Pengajuan Minimal H-')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('hari sebelum')
                            ->helperText('Contoh: 3 berarti cuti harus diajukan H-3.'),
                        TextInput::make('max_days_after_sick_leave')
                            ->label('Pengajuan Maksimal H+')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('hari sesudah')
                            ->helperText('Contoh: 2 berarti izin sakit boleh diajukan sampai H+2.'),
                    ]),
            ]);
    }
}
