<?php

namespace App\Filament\Resources\AttendanceCorrections\Pages;

use App\Filament\Resources\AttendanceCorrections\AttendanceCorrectionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use App\Support\CorrectionRules;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

class EditAttendanceCorrection extends EditRecord
{
    protected static string $resource = AttendanceCorrectionResource::class;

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

    protected function beforeSave(): void
    {
        $errors = CorrectionRules::checkFormData($this->form->getRawState(), $this->record->getKey());

        if ($errors !== []) {
            Notification::make()
                ->title('Pengajuan tidak memenuhi aturan')
                ->body(new HtmlString(implode('<br>', array_map('e', $errors))))
                ->danger()->persistent()->send();

            $this->halt();
        }
    }
}
