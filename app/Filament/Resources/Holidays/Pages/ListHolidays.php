<?php

namespace App\Filament\Resources\Holidays\Pages;

use App\Filament\Resources\Holidays\HolidayResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use App\Support\HolidaySync;


class ListHolidays extends ListRecords
{
    protected static string $resource = HolidayResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kalender')
                ->label('Kalender')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('gray')
                ->modalHeading('Kalender Hari Libur')
                ->modalWidth('5xl')
                ->modalContent(fn () => view('filament.holiday-calendar-modal'))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Tutup'),
            Action::make('tarikApi')
                ->label('Tarik dari Kalender Nasional')
                ->icon(Heroicon::OutlinedCloudArrowDown)
                ->color('gray')
                ->modalHeading('Tarik Hari Libur dari API')
                ->modalDescription('Mengambil libur nasional & cuti bersama dari API kalender nasional (alamat API bisa diatur di Pengaturan Sistem). Tanggal yang sudah ada akan diperbarui.')
                ->schema([
                    Select::make('year')->label('Tahun')->native(false)->required()
                        ->options(fn (): array => collect(range(now()->year - 1, now()->year + 2))->mapWithKeys(fn ($y) => [$y => (string) $y])->all())
                        ->default(now()->year),
                ])
                ->action(function (array $data): void {
                    try {
                        $count = HolidaySync::sync((int) $data['year']);
                        Notification::make()->title("Berhasil menarik {$count} hari libur tahun {$data['year']}")->success()->send();
                    } catch (\Throwable $e) {
                        Notification::make()->title('Gagal menarik data dari API')->body($e->getMessage())->danger()->send();
                    }
                }),
            CreateAction::make(),
        ];
    }
}
