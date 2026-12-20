<?php

namespace App\Filament\Resources\FeatureRules\Schemas;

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

class FeatureRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        $options = fn (Get $get): array => $get('scope_type') === 'employee'
            ? \App\Models\Employee::query()->orderBy('full_name')->pluck('full_name', 'id')->all()
            : \App\Models\Department::query()->orderBy('name')->pluck('name', 'id')->all();

        $featureSelects = collect(\App\Support\FeatureResolver::features())
            ->map(fn (string $label, string $key) => Select::make('f_'.$key)->label($label)->native(false)->default('inherit')
                ->options(['inherit' => 'Ikuti pengaturan global', 'on' => 'Aktifkan', 'off' => 'Nonaktifkan']))
            ->values()->all();

        return $schema->components([
            Section::make('Berlaku untuk')->columnSpanFull()->columns(2)->schema([
                Select::make('scope_type')->label('Berlaku untuk')->native(false)->required()->live()
                    ->options(['department' => 'Divisi', 'employee' => 'Karyawan terpilih'])
                    ->default(fn () => request()->query('employee') ? 'employee' : 'department')
                    ->afterStateUpdated(fn (Set $set) => $set('target_ids', [])),
                Select::make('target_ids')->label(fn (Get $get): string => $get('scope_type') === 'employee' ? 'Karyawan (boleh banyak)' : 'Divisi (boleh banyak)')
                    ->multiple()->searchable()->required()->options($options)
                    ->default(fn () => request()->query('employee') ? [(int) request()->query('employee')] : [])
                    ->visibleOn('create'),
                Select::make('scope_id')->label('Target')->searchable()->required()->options($options)->visibleOn('edit'),
            ]),
            Section::make('Atur Fitur')
                ->description('Pilih "Aktifkan" / "Nonaktifkan" untuk fitur yang ingin diatur. "Ikuti pengaturan global" = tidak ada aturan khusus (aturan lama dihapus). Aturan karyawan lebih diutamakan daripada aturan divisi.')
                ->visibleOn('create')->columns(2)->columnSpanFull()->schema($featureSelects),
            Section::make('Fitur')->visibleOn('edit')->columns(2)->columnSpanFull()->schema([
                Select::make('feature')->label('Fitur')->options(\App\Support\FeatureResolver::features())->required()->native(false),
                Toggle::make('is_enabled')->label('Aktif')->inline(false),
            ]),
        ]);
    }
}
