<?php

namespace App\Filament\Resources\Leaves\Schemas;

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

class LeaveForm
{
    public static function configure(Schema $schema): Schema
    {
        $recalc = function (Get $get, Set $set): void {
            $start = $get('start_date');
            $end = $get('end_date');

            if ($start && $end) {
                $set('total_days', max(1, (int) \Illuminate\Support\Carbon::parse($start)->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($end)->startOfDay(), false) + 1));
            }
        };

        return $schema->components([
            Section::make('Pengajuan Izin / Cuti')->columnSpanFull()->columns(2)->schema([
                Select::make('employee_id')->label('Karyawan')->relationship('employee', 'full_name')->searchable()->preload()->required(),
                Select::make('leave_type_id')->label('Jenis Izin / Cuti')
                    ->relationship('leaveType', 'name', modifyQueryUsing: fn ($query) => $query->where('is_active', true)->orderBy('code'))
                    ->searchable()->preload()->required(),
                DatePicker::make('start_date')->label('Tanggal Mulai')->native(false)->displayFormat('d F Y')->required()->live()->afterStateUpdated($recalc),
                DatePicker::make('end_date')->label('Tanggal Selesai')->native(false)->displayFormat('d F Y')->required()->live()
                    ->afterOrEqual('start_date')->afterStateUpdated($recalc),
                TextInput::make('total_days')->label('Jumlah Hari')->numeric()->step(0.5)->minValue(0.5)->required()->default(1)->suffix('hari'),
                Select::make('status')->label('Status')->options(\App\Enums\ApprovalStatus::class)
                    ->default(\App\Enums\ApprovalStatus::Pending->value)->required()->native(false),
                Textarea::make('reason')->label('Alasan')->rows(3)->columnSpanFull(),
                FileUpload::make('attachment')->label('Lampiran (foto / surat dokter)')->disk('public')->visibility('public')
                    ->directory('izin-cuti')->maxSize(4096)->columnSpanFull(),
            ]),
        ]);
    }
}
