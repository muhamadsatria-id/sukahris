<?php

namespace App\Filament\Resources\AttendanceCorrections\Schemas;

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

class AttendanceCorrectionForm
{
    private static function needs(mixed $type, array $which): bool
    {
        $v = $type instanceof \BackedEnum ? $type->value : $type;

        return in_array($v, $which, true);
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pengajuan Absen Susulan')->columnSpanFull()->columns(2)->schema([
                Select::make('employee_id')->label('Karyawan')->relationship('employee', 'full_name')->searchable()->preload()->required(),
                DatePicker::make('attendance_date')->label('Tanggal Lupa Absen')->native(false)->displayFormat('d F Y')->required()->maxDate(today())
                    ->helperText(fn (): string => 'Maksimal H+'.\App\Models\AppSetting::current()->max_days_late_submission.' dari tanggal tersebut.'),
                Select::make('type')->label('Jenis')->options(\App\Enums\CorrectionType::class)->required()->native(false)->live(),
                Toggle::make('skip_rules')->label('Abaikan batas waktu pengajuan')->inline(false)->dehydrated(false)
                    ->visible(fn (): bool => (bool) auth()->user()?->can('approval_rules.override'))
                    ->helperText('Khusus admin: lewati batas H+N.'),
                TimePicker::make('check_in_time')->label('Jam Masuk')->seconds(false)
                    ->visible(fn (Get $get): bool => self::needs($get('type'), ['missed_check_in', 'both'])),
                TimePicker::make('check_out_time')->label('Jam Pulang')->seconds(false)
                    ->visible(fn (Get $get): bool => self::needs($get('type'), ['missed_check_out', 'both'])),
                Textarea::make('reason')->label('Alasan')->rows(3)->required()->columnSpanFull(),
                FileUpload::make('evidence_photo')->label('Bukti (foto)')->image()->disk('public')->visibility('public')
                    ->directory('absen-susulan')->maxSize(4096)->columnSpanFull(),
            ]),
        ]);
    }
}
