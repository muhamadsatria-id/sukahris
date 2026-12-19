<?php

namespace App\Filament\Resources\ApprovalRules\Schemas;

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

class ApprovalRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        $employees = fn (): array => \App\Models\Employee::query()->where('is_active', true)->orderBy('full_name')->pluck('full_name', 'id')->all();

        return $schema->components([
            Section::make('Aturan ini berlaku untuk')->columnSpanFull()->columns(3)->schema([
                Select::make('target_type')->label('Berlaku untuk')->native(false)->required()->live()
                    ->options(['department' => 'Satu divisi', 'employee' => 'Karyawan tertentu'])
                    ->default('department')
                    ->afterStateUpdated(fn (Set $set) => $set('target_id', null)),
                Select::make('target_id')->searchable()->required()
                    ->label(fn (Get $get): string => $get('target_type') === 'employee' ? 'Karyawan' : 'Divisi')
                    ->options(fn (Get $get): array => $get('target_type') === 'employee'
                        ? \App\Models\Employee::query()->orderBy('full_name')->pluck('full_name', 'id')->all()
                        : \App\Models\Department::query()->orderBy('name')->pluck('name', 'id')->all()),
                Select::make('module_type')->label('Jenis Pengajuan')->native(false)->required()
                    ->options(\App\Enums\ApprovalModule::class)->default('all')
                    ->helperText('"Semua" berlaku untuk izin/cuti, lembur, dan absen susulan.'),
            ]),
            Section::make('Daftar Approver (berurutan)')
                ->description('Urutan dari atas ke bawah = Level 1, 2, dst. Geser untuk mengubah urutan. Level "Wajib" harus disetujui sebelum level di atasnya; level tidak wajib boleh dilewati. Aturan karyawan lebih diutamakan daripada aturan divisi.')
                ->visibleOn('create')->columnSpanFull()->schema([
                    Repeater::make('approvers')->hiddenLabel()
                        ->table([
                            TableColumn::make('Approver'),
                            TableColumn::make('Wajib?')->width('110px')->alignment('center'),
                        ])
                        ->compact()->reorderable()->defaultItems(1)->minItems(1)
                        ->addActionLabel('+ Tambah Level')
                        ->schema([
                            Select::make('approver_id')->options($employees)->searchable()->required(),
                            Toggle::make('is_mandatory')->default(true),
                        ]),
                ]),
            Section::make('Approver')->visibleOn('edit')->columnSpanFull()->columns(3)->schema([
                Select::make('approver_id')->label('Approver')->options($employees)->searchable()->required(),
                TextInput::make('approval_level')->label('Level')->numeric()->minValue(1)->required(),
                Toggle::make('is_mandatory')->label('Wajib')->inline(false),
            ]),
        ]);
    }
}
