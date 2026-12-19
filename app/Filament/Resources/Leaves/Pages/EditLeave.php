<?php

namespace App\Filament\Resources\Leaves\Pages;

use App\Filament\Resources\Leaves\LeaveResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use App\Support\LeaveRules;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

class EditLeave extends EditRecord
{
    protected static string $resource = LeaveResource::class;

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
        return LeaveRules::normalize($data);
    }

    protected function beforeSave(): void
    {
        $errors = LeaveRules::checkFormData($this->form->getRawState(), $this->record->getKey());

        if ($errors !== []) {
            Notification::make()
                ->title('Pengajuan tidak memenuhi aturan')
                ->body(new HtmlString(implode('<br>', array_map('e', $errors))))
                ->danger()->persistent()->send();

            $this->halt();
        }
    }
}
