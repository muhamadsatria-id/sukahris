<?php

namespace App\Filament\Resources\LeaveReports;

use App\Filament\Resources\LeaveReports\Pages\ListLeaveReports;
use App\Filament\Resources\LeaveReports\Schemas\LeaveReportForm;
use App\Filament\Resources\LeaveReports\Tables\LeaveReportsTable;
use App\Models\Leave;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class LeaveReportResource extends Resource
{
    protected static ?string $model = Leave::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Laporan Cuti';

    protected static ?string $pluralModelLabel = 'Laporan Cuti';

    protected static ?string $navigationLabel = 'Laporan Cuti';

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $slug = 'laporan-cuti';

    public static function form(Schema $schema): Schema
    {
        return LeaveReportForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeaveReportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeaveReports::route('/'),
        ];
    }
}
