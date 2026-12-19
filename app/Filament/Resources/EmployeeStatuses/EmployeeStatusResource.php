<?php

namespace App\Filament\Resources\EmployeeStatuses;

use App\Filament\Resources\EmployeeStatuses\Pages\CreateEmployeeStatus;
use App\Filament\Resources\EmployeeStatuses\Pages\EditEmployeeStatus;
use App\Filament\Resources\EmployeeStatuses\Pages\ListEmployeeStatuses;
use App\Filament\Resources\EmployeeStatuses\Schemas\EmployeeStatusForm;
use App\Filament\Resources\EmployeeStatuses\Tables\EmployeeStatusesTable;
use App\Models\EmployeeStatus;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeStatusResource extends Resource
{
    protected static ?string $model = EmployeeStatus::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 7;

    protected static ?string $modelLabel = 'Status Karyawan';

    protected static ?string $pluralModelLabel = 'Status Karyawan';

    protected static ?string $navigationLabel = 'Status Karyawan';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return EmployeeStatusForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeeStatusesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeStatuses::route('/'),
            'create' => CreateEmployeeStatus::route('/create'),
            'edit' => EditEmployeeStatus::route('/{record}/edit'),
        ];
    }
}
