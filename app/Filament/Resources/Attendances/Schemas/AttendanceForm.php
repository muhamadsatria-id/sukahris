<?php

namespace App\Filament\Resources\Attendances\Schemas;

use Filament\Forms\Components\DateTimePicker;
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

class AttendanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Absensi')->description('Input / koreksi absensi oleh admin. Jam masuk & pulang dicocokkan dengan jadwal shift karyawan untuk menghitung telat dan jam kerja.')
                ->columnSpanFull()->columns(2)->schema([
                    Select::make('employee_id')->label('Karyawan')->relationship('employee', 'full_name')->searchable()->preload()->required()->live(),
                    DatePicker::make('date')->label('Tanggal')->native(false)->displayFormat('d F Y')->required()->maxDate(today())
                        ->unique(modifyRuleUsing: fn (\Illuminate\Validation\Rules\Unique $rule, Get $get) => $rule->where('employee_id', $get('employee_id')), ignoreRecord: true),
                    DateTimePicker::make('check_in_at')->label('Jam Masuk')->seconds(false)->native(false),
                    DateTimePicker::make('check_out_at')->label('Jam Pulang')->seconds(false)->native(false)->afterOrEqual('check_in_at'),
                    Select::make('status')->label('Status')->native(false)->required()->default('auto')
                        ->options(['auto' => 'Otomatis (hitung dari jam & jadwal)'] + \App\Enums\AttendanceStatus::options())
                        ->formatStateUsing(fn ($state) => $state instanceof \BackedEnum ? $state->value : $state),
                    Select::make('work_location_id')->label('Lokasi Kerja')->relationship('workLocation', 'name')->searchable()->preload(),
                    Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }
}
