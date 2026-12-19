<?php

namespace App\Filament\Resources\MobileMenuOverrides\Pages;

use App\Filament\Resources\MobileMenuOverrides\MobileMenuOverrideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMobileMenuOverrides extends ListRecords
{
    protected static string $resource = MobileMenuOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
