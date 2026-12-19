<?php

namespace App\Filament\Resources\MobileMenuOverrides\Pages;

use App\Filament\Resources\MobileMenuOverrides\MobileMenuOverrideResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMobileMenuOverride extends EditRecord
{
    protected static string $resource = MobileMenuOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan berhasil disimpan';
    }
}
