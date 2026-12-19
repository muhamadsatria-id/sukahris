<?php

namespace App\Filament\Resources\LeaveReports\Pages;

use App\Filament\Resources\LeaveReports\LeaveReportResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLeaveReports extends ListRecords
{
    protected static string $resource = LeaveReportResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
