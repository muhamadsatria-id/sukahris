<?php

namespace App\Filament\Resources\Overtimes\Pages;

use App\Filament\Resources\Overtimes\OvertimeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use App\Support\OvertimeRules;
use App\Support\OvertimeService;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

class EditOvertime extends EditRecord
{
    protected static string $resource = OvertimeResource::class;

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

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return OvertimeService::normalizeManual($data, false);
    }

    protected function beforeSave(): void
    {
        $errors = OvertimeRules::checkFormData($this->form->getRawState(), $this->record->getKey());

        if ($errors !== []) {
            Notification::make()
                ->title('Data lembur tidak memenuhi aturan')
                ->body(new HtmlString(implode('<br>', array_map('e', $errors))))
                ->danger()->persistent()->send();

            $this->halt();
        }
    }
}
