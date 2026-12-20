<?php

namespace App\Filament\Resources\FeatureRules\Pages;

use App\Filament\Resources\FeatureRules\FeatureRuleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFeatureRule extends EditRecord
{
    protected static string $resource = FeatureRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \App\Support\DeletionGuard::deleteAction(),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan berhasil disimpan';
    }
}
