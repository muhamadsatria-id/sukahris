<?php

namespace App\Filament\Resources\Leaves\Pages;

use App\Filament\Resources\Leaves\LeaveResource;
use Filament\Resources\Pages\CreateRecord;
use App\Support\LeaveRules;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

class CreateLeave extends CreateRecord
{
    protected static string $resource = LeaveResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Data berhasil ditambahkan';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return LeaveRules::normalize($data);
    }

    protected function beforeCreate(): void
    {
        $errors = LeaveRules::checkFormData($this->form->getRawState(), null);

        if ($errors !== []) {
            Notification::make()
                ->title('Pengajuan tidak memenuhi aturan')
                ->body(new HtmlString(implode('<br>', array_map('e', $errors))))
                ->danger()->persistent()->send();

            $this->halt();
        }
    }
}
