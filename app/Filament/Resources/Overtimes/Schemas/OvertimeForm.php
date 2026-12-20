<?php

namespace App\Filament\Resources\Overtimes\Schemas;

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

class OvertimeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Lembur')
                ->description('Input lembur oleh admin. Lembur dari absen aplikasi mobile masuk otomatis. Semua lembur diproses lewat persetujuan.')
                ->columnSpanFull()->columns(2)->schema([
                    Select::make('employee_id')->label('Karyawan')->relationship('employee', 'full_name')->searchable()->preload()->required(),
                    DatePicker::make('date')->label('Tanggal Lembur')->native(false)->displayFormat('d F Y')->required()->maxDate(today()),
                    TimePicker::make('start_time')->label('Jam Mulai')->seconds(false)->required(),
                    TimePicker::make('end_time')->label('Jam Selesai')->seconds(false)->required()
                        ->helperText('Jika melewati tengah malam, isi jam selesai hari berikutnya; durasi dihitung otomatis.'),
                    Toggle::make('skip_rules')->label('Abaikan batas waktu input')->inline(false)->dehydrated(false)
                        ->visible(fn (): bool => (bool) auth()->user()?->can('approval_rules.override'))
                        ->helperText('Khusus admin: lewati batas H+N.'),
                    Textarea::make('description')->label('Keterangan Pekerjaan')->rows(3)->columnSpanFull(),
                    FileUpload::make('evidence_photo')->label('Bukti (foto)')->image()->disk('public')->visibility('public')
                        ->directory('lembur')->maxSize(4096)->columnSpanFull(),
                ]),
        ]);
    }
}
