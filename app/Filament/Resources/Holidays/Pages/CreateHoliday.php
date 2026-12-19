<?php

namespace App\Filament\Resources\Holidays\Pages;

use App\Filament\Resources\Holidays\HolidayResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Holiday;
use Illuminate\Database\Eloquent\Model;

class CreateHoliday extends CreateRecord
{
    protected static string $resource = HolidayResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Data berhasil ditambahkan';
    }


    /** Membuat banyak hari libur sekaligus dari Repeater. */
    protected function handleRecordCreation(array $data): Model
    {
        $last = null;

        foreach ($data['items'] ?? [] as $item) {
            $last = Holiday::query()->updateOrCreate(
                ['date' => $item['date']],
                ['name' => $item['name'], 'is_national_holiday' => (bool) ($item['is_national_holiday'] ?? true)],
            );
        }

        return $last ?? new Holiday();
    }
}
