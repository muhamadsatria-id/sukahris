<?php

namespace App\Filament\Resources\LeaveTypes\Schemas;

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

class LeaveTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Jenis Izin / Cuti')->columnSpanFull()->columns(3)->schema([
                TextInput::make('code')->label('Kode')->maxLength(20)->unique(ignoreRecord: true)->placeholder('CT / IK-1'),
                TextInput::make('name')->label('Nama')->required()->maxLength(255)->columnSpan(2),
                TextInput::make('duration_text')->label('Jatah / Durasi')->maxLength(255)->placeholder('Contoh: 3 hari')->columnSpan(2),
                Select::make('gender_restriction')->label('Khusus')->native(false)->placeholder('Semua karyawan')
                    ->options(['female' => 'Perempuan', 'male' => 'Laki-laki']),
                Textarea::make('description')->label('Keterangan / Syarat Lampiran')->rows(2)->columnSpanFull(),
            ]),
            Section::make('Aturan')->columnSpanFull()->columns(2)->schema([
                Toggle::make('deduct_annual_quota')->label('Potong Kuota Cuti Tahunan')->inline(false)
                    ->helperText('Jika aktif, pengajuan ini mengurangi jatah cuti tahunan.'),
                Toggle::make('is_paid')->label('Tetap Dibayar')->default(true)->inline(false)
                    ->helperText('Jika nonaktif, gaji harian dipotong (no work no pay).'),
                Toggle::make('require_attachment')->label('Wajib Lampiran')->inline(false)
                    ->helperText('Wajib upload foto / surat dokter.'),
                Toggle::make('count_calendar_days')->label('Hitung Hari Kalender')->inline(false)
                    ->helperText('Aktif: akhir pekan & tanggal merah ikut dihitung (misal cuti melahirkan). Nonaktif: hanya hari kerja.'),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
            ]),
            Section::make('Batas Pengajuan')->description('Kosongkan jika tidak ada batasan.')->columnSpanFull()->columns(2)->schema([
                TextInput::make('max_days_per_request')->label('Maks. Hari per Pengajuan')->numeric()->minValue(1)->suffix('hari'),
                TextInput::make('min_service_months')->label('Masa Kerja Minimal')->numeric()->minValue(0)->suffix('bulan')
                    ->helperText('Contoh: cuti tahunan berlaku setelah 12 bulan.'),
                TextInput::make('min_days_before_annual_leave')->label('Pengajuan Minimal H-')->numeric()->minValue(0)->suffix('hari sebelum')
                    ->helperText('Contoh: 3 = harus diajukan H-3.'),
                TextInput::make('max_days_after_sick_leave')->label('Pengajuan Maksimal H+')->numeric()->minValue(0)->suffix('hari sesudah')
                    ->helperText('Contoh: 2 = boleh diajukan sampai H+2.'),
            ]),
        ]);
    }
}
