<?php

namespace App\Filament\Resources\Roles\Schemas;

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

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        $sections = collect(\App\Support\Permissions::groups())->map(fn (array $g, string $key) => Section::make($g['label'])
            ->collapsible()->collapsed()
            ->schema([
                CheckboxList::make('perm_'.$key)->hiddenLabel()->options($g['permissions'])->columns(3)->bulkToggleable(),
            ]))->values()->all();

        return $schema->components([
            Section::make('Informasi Role')->columnSpanFull()->columns(2)->schema([
                TextInput::make('name')->label('Nama Role')->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('slug')->label('Kode')->disabled()->dehydrated(false)->placeholder('Dibuat otomatis dari nama'),
                Textarea::make('description')->label('Keterangan')->rows(2)->columnSpanFull(),
                Toggle::make('is_full_access')->label('Full akses (semua fitur aktif)')->live()->inline(false)
                    ->helperText('Aktifkan untuk memberi semua hak akses sekaligus. Matikan untuk memilih fitur satu per satu.')
                    ->columnSpanFull(),
            ]),
            Section::make('Hak Akses per Fitur')
                ->description('Centang fitur yang boleh dipakai role ini. Gunakan "Pilih semua" di tiap kelompok untuk mempercepat.')
                ->visible(fn (Get $get): bool => ! $get('is_full_access'))
                ->columnSpanFull()
                ->schema($sections),
        ]);
    }
}
