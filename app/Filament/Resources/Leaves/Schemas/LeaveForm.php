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
            $days = \App\Support\WorkCalendar::effectiveDaysFor($get('employee_id'), $get('leave_type_id'), $get('start_date'), $get('end_date'));

            if ($days !== null) {
                $set('total_days', $days);
            }
        };

        return $schema->components([
            Section::make('Pengajuan Izin / Cuti')->columnSpanFull()->columns(2)->schema([
                Select::make('employee_id')->label('Karyawan')->relationship('employee', 'full_name')->searchable()->preload()->required()
                    ->live()->afterStateUpdated($recalc)
                    ->helperText(function (Get $get): ?string {
                        $e = $get('employee_id') ? \App\Models\Employee::query()->find($get('employee_id')) : null;

                        return $e ? 'Sisa kuota cuti tahunan: '.rtrim(rtrim((string) $e->annual_leave_quota, '0'), '.').' hari' : null;
                    }),
                Select::make('leave_type_id')->label('Jenis Izin / Cuti')
                    ->relationship('leaveType', 'name', modifyQueryUsing: fn ($query) => $query->where('is_active', true)->orderBy('code'))
                    ->searchable()->preload()->required()->live()->afterStateUpdated($recalc)
                    ->helperText(fn (Get $get): ?string => \App\Support\LeaveRules::hint($get('leave_type_id'))),
                DatePicker::make('start_date')->label('Tanggal Mulai')->native(false)->displayFormat('d F Y')->required()
                    ->live()->afterStateUpdated($recalc),
                DatePicker::make('end_date')->label('Tanggal Selesai')->native(false)->displayFormat('d F Y')->required()
                    ->afterOrEqual('start_date')->live()->afterStateUpdated($recalc),
                TextInput::make('total_days')->label('Jumlah Hari Kerja Efektif')->numeric()->step(0.5)->minValue(0.5)->default(1)->suffix('hari')
                    ->readOnly(fn (Get $get): bool => filled($get('start_date')) && filled($get('end_date')) && $get('start_date') !== $get('end_date'))
                    ->helperText('Dihitung otomatis: tidak termasuk hari libur mingguan (sesuai shift) dan tanggal merah. Khusus 1 hari boleh diisi 0,5 (setengah hari).'),
                Toggle::make('skip_rules')->label('Abaikan batas waktu pengajuan')->inline(false)->dehydrated(false)
                    ->visible(fn (): bool => (bool) auth()->user()?->can('approval_rules.override'))
                    ->helperText('Khusus admin: lewati aturan H-N / H+N saat menginput atas nama karyawan.'),
                Textarea::make('reason')->label('Alasan')->rows(3)->columnSpanFull(),
                FileUpload::make('attachment')->label('Lampiran (foto / surat dokter)')->disk('public')->visibility('public')
                    ->directory('izin-cuti')->maxSize(4096)->columnSpanFull(),
            ]),
        ]);
    }
}
