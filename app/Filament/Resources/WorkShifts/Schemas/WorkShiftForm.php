<?php

namespace App\Filament\Resources\WorkShifts\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class WorkShiftForm
{
    public const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Shift')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Shift')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Shift Kantor Reguler'),
                        Textarea::make('description')
                            ->label('Keterangan')
                            ->rows(2),
                    ]),
                Section::make('Aturan Jam Kerja per Hari')
                    ->description('Atur jam masuk, jam pulang, istirahat, toleransi telat, dan otomatisasi absen untuk setiap hari.')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('details')
                            ->label('Detail per Hari')
                            ->relationship('details')
                            ->hiddenLabel()
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => self::DAYS[$state['day_of_week'] ?? 0] ?? null)
                            ->default(fn (): array => collect(self::DAYS)->map(fn (string $name, int $day): array => [
                                'day_of_week' => $day,
                                'is_working_day' => $day <= 5,
                                'check_in_time' => $day <= 5 ? '08:00:00' : null,
                                'check_out_time' => $day <= 5 ? '17:00:00' : null,
                                'break_start' => $day <= 5 ? '12:00:00' : null,
                                'break_end' => $day <= 5 ? '13:00:00' : null,
                                'late_tolerance_minutes' => 0,
                                'max_late_minutes' => null,
                                'auto_checkin_radius' => false,
                                'auto_checkout_enabled' => false,
                            ])->values()->all())
                            ->columns(4)
                            ->schema([
                                Select::make('day_of_week')
                                    ->label('Hari')
                                    ->options(self::DAYS)
                                    ->required()
                                    ->disabled()
                                    ->dehydrated(),
                                Toggle::make('is_working_day')
                                    ->label('Hari Masuk')
                                    ->default(true)
                                    ->live()
                                    ->inline(false)
                                    ->columnSpan(3),
                                TimePicker::make('check_in_time')
                                    ->label('Jam Masuk')
                                    ->seconds(false)
                                    ->required(fn (Get $get): bool => (bool) $get('is_working_day')),
                                TimePicker::make('check_out_time')
                                    ->label('Jam Pulang')
                                    ->seconds(false)
                                    ->required(fn (Get $get): bool => (bool) $get('is_working_day')),
                                TimePicker::make('break_start')
                                    ->label('Mulai Istirahat')
                                    ->seconds(false),
                                TimePicker::make('break_end')
                                    ->label('Selesai Istirahat')
                                    ->seconds(false),
                                TextInput::make('late_tolerance_minutes')
                                    ->label('Toleransi Telat')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->suffix('menit')
                                    ->helperText('Menit keterlambatan yang belum dihitung telat.'),
                                TextInput::make('max_late_minutes')
                                    ->label('Batas Maksimal Telat')
                                    ->numeric()
                                    ->minValue(0)
                                    ->suffix('menit')
                                    ->helperText('Lewat batas ini absen masuk terkunci / dianggap alpa.'),
                                Toggle::make('auto_checkin_radius')
                                    ->label('Auto Check-in Radius')
                                    ->helperText('Otomatis hadir saat masuk radius lokasi.')
                                    ->inline(false),
                                Toggle::make('auto_checkout_enabled')
                                    ->label('Auto Check-out')
                                    ->helperText('Otomatis pulang sesuai jadwal jika lupa absen.')
                                    ->inline(false),
                            ]),
                    ]),
            ]);
    }
}
