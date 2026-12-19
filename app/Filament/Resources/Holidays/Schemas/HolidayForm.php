<?php

namespace App\Filament\Resources\Holidays\Schemas;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class HolidayForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            // --- tambah banyak sekaligus (halaman Buat)
            Section::make('Daftar Hari Libur')
                ->description('Tambahkan satu atau banyak tanggal sekaligus. Tanggal yang sudah ada akan diperbarui.')
                ->visibleOn('create')->columnSpanFull()->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->table([
                            TableColumn::make('Tanggal')->width('200px'),
                            TableColumn::make('Nama Hari Libur'),
                            TableColumn::make('Libur Nasional?')->width('140px')->alignment('center'),
                        ])
                        ->compact()
                        ->defaultItems(1)->minItems(1)
                        ->addActionLabel('+ Tambah Tanggal')
                        ->schema([
                            DatePicker::make('date')->required()->native(false)->displayFormat('d M Y')->distinct(),
                            TextInput::make('name')->required()->maxLength(255)->placeholder('Contoh: Hari Kemerdekaan RI'),
                            Toggle::make('is_national_holiday')->default(true),
                        ]),
                ]),
            // --- ubah satu data (halaman Edit)
            Section::make('Hari Libur')->visibleOn('edit')->columnSpanFull()->columns(2)->schema([
                DatePicker::make('date')->label('Tanggal')->required()->native(false)->displayFormat('d F Y')->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama Hari Libur')->required()->maxLength(255),
                Toggle::make('is_national_holiday')->label('Libur Nasional')->helperText('Matikan jika ini cuti bersama.'),
            ]),
        ]);
    }
}
