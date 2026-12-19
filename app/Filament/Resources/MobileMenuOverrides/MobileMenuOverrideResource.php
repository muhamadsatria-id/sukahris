<?php

namespace App\Filament\Resources\MobileMenuOverrides;

use App\Filament\Resources\MobileMenuOverrides\Pages\EditMobileMenuOverride;
use App\Filament\Resources\MobileMenuOverrides\Pages\ListMobileMenuOverrides;
use App\Filament\Resources\MobileMenuOverrides\Schemas\MobileMenuOverrideForm;
use App\Filament\Resources\MobileMenuOverrides\Tables\MobileMenuOverridesTable;
use App\Models\Employee;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MobileMenuOverrideResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Pengecualian Menu Mobile';

    protected static ?string $pluralModelLabel = 'Pengecualian Menu Mobile';

    protected static ?string $navigationLabel = 'Pengecualian Menu Mobile';

    protected static ?string $recordTitleAttribute = 'full_name';

    protected static ?string $slug = 'pengecualian-menu-mobile';

    public static function form(Schema $schema): Schema
    {
        return MobileMenuOverrideForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MobileMenuOverridesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMobileMenuOverrides::route('/'),
            'edit' => EditMobileMenuOverride::route('/{record}/edit'),
        ];
    }
}
