<?php

namespace App\Filament\Resources\WorkShifts\Schemas;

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

class WorkShiftForm
{
    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Shift')->columnSpanFull()->schema([
                TextInput::make('name')->label('Nama Shift')->required()->maxLength(255)->placeholder('Contoh: Shift Kantor Reguler'),
                Textarea::make('description')->label('Keterangan')->rows(2),
            ]),
            Section::make('Aturan Jam Kerja per Hari')
                ->description('Satu baris = satu hari. Isi jam masuk, jam pulang, istirahat, toleransi telat, dan otomatisasi absen.')
                ->columnSpanFull()->schema([
                    Repeater::make('details')
                        ->relationship('details')
                        ->hiddenLabel()
                        ->table([
                            TableColumn::make('Hari')->width('110px'),
                            TableColumn::make('Masuk?')->width('80px')->alignment('center'),
                            TableColumn::make('Jam Masuk')->width('120px'),
                            TableColumn::make('Jam Pulang')->width('120px'),
                            TableColumn::make('Mulai Istirahat')->width('120px'),
                            TableColumn::make('Selesai Istirahat')->width('120px'),
                            TableColumn::make('Toleransi Telat (mnt)')->width('120px'),
                            TableColumn::make('Maks. Telat (mnt)')->width('120px'),
                            TableColumn::make('Auto Check-in')->width('100px')->alignment('center'),
                            TableColumn::make('Auto Check-out')->width('100px')->alignment('center'),
                        ])
                        ->compact()
                        ->addable(false)->deletable(false)->reorderable(false)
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
                        ->schema([
                            Select::make('day_of_week')->options(self::DAYS)->required()->disabled()->dehydrated()->native(false),
                            Toggle::make('is_working_day')->default(true)->live(),
                            TimePicker::make('check_in_time')->seconds(false)->required(fn (Get $get): bool => (bool) $get('is_working_day')),
                            TimePicker::make('check_out_time')->seconds(false)->required(fn (Get $get): bool => (bool) $get('is_working_day')),
                            TimePicker::make('break_start')->seconds(false),
                            TimePicker::make('break_end')->seconds(false),
                            TextInput::make('late_tolerance_minutes')->numeric()->minValue(0)->default(0),
                            TextInput::make('max_late_minutes')->numeric()->minValue(0),
                            Toggle::make('auto_checkin_radius'),
                            Toggle::make('auto_checkout_enabled'),
                        ]),
                ]),
        ]);
    }
}
