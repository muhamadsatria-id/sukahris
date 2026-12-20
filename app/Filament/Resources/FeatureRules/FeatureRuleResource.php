<?php

namespace App\Filament\Resources\FeatureRules;

use App\Filament\Resources\FeatureRules\Pages\CreateFeatureRule;
use App\Filament\Resources\FeatureRules\Pages\EditFeatureRule;
use App\Filament\Resources\FeatureRules\Pages\ListFeatureRules;
use App\Filament\Resources\FeatureRules\Schemas\FeatureRuleForm;
use App\Filament\Resources\FeatureRules\Tables\FeatureRulesTable;
use App\Models\FeatureRule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FeatureRuleResource extends Resource
{
    protected static ?string $model = FeatureRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Aturan Fitur';

    protected static ?string $pluralModelLabel = 'Aturan Fitur Karyawan';

    protected static ?string $navigationLabel = 'Aturan Fitur Karyawan';

    protected static ?string $recordTitleAttribute = 'feature';

    public static function form(Schema $schema): Schema
    {
        return FeatureRuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FeatureRulesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeatureRules::route('/'),
            'create' => CreateFeatureRule::route('/create'),
            'edit' => EditFeatureRule::route('/{record}/edit'),
        ];
    }
}
