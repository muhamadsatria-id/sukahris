<?php

namespace App\Filament\Resources\FeatureRules\Pages;

use App\Filament\Resources\FeatureRules\FeatureRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFeatureRules extends ListRecords
{
    protected static string $resource = FeatureRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
