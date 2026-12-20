<?php

namespace App\Filament\Resources\Overtimes\Pages;

use App\Filament\Resources\Overtimes\OvertimeResource;
use Filament\Resources\Pages\CreateRecord;
use App\Support\OvertimeRules;
use App\Support\OvertimeService;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

class CreateOvertime extends CreateRecord
{
    protected static string $resource = OvertimeResource::class;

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
        return OvertimeService::normalizeManual($data, true);
    }

    protected function beforeCreate(): void
    {
        $errors = OvertimeRules::checkFormData($this->form->getRawState(), null);

        if ($errors !== []) {
            Notification::make()
                ->title('Data lembur tidak memenuhi aturan')
                ->body(new HtmlString(implode('<br>', array_map('e', $errors))))
                ->danger()->persistent()->send();

            $this->halt();
        }
    }
}
