<?php

namespace App\Filament\Resources\AttendanceCorrections\Pages;

use App\Filament\Resources\AttendanceCorrections\AttendanceCorrectionResource;
use Filament\Resources\Pages\CreateRecord;
use App\Support\CorrectionRules;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

class CreateAttendanceCorrection extends CreateRecord
{
    protected static string $resource = AttendanceCorrectionResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Data berhasil ditambahkan';
    }

    protected function beforeCreate(): void
    {
        $errors = CorrectionRules::checkFormData($this->form->getRawState(), null);

        if ($errors !== []) {
            Notification::make()
                ->title('Pengajuan tidak memenuhi aturan')
                ->body(new HtmlString(implode('<br>', array_map('e', $errors))))
                ->danger()->persistent()->send();

            $this->halt();
        }
    }
}
