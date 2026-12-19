<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Enums\AttendanceMode;
use App\Enums\Role;
use App\Models\Employee;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('profile_photo')
                    ->label('Foto')
                    ->circular(),
                TextColumn::make('nip')
                    ->label('NIP')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('full_name')
                    ->label('Nama Lengkap')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('department.name')
                    ->label('Divisi')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('position.name')
                    ->label('Jabatan')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('employeeStatus.name')
                    ->label('Status Karyawan')
                    ->badge()
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('role')
                    ->label('Role')
                    ->badge()
                    ->toggleable(),
                TextColumn::make('attendance_mode')
                    ->label('Mode Absen')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')
                    ->label('No. HP')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('whatsapp_number')
                    ->label('No. WhatsApp')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('-'),
                TextColumn::make('join_date')
                    ->label('Tanggal Masuk')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('department_id')
                    ->label('Divisi')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('employment_status_id')
                    ->label('Status Karyawan')
                    ->relationship('employeeStatus', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('attendance_mode')
                    ->label('Mode Lokasi Absen')
                    ->options(AttendanceMode::class),
                SelectFilter::make('role')
                    ->label('Role')
                    ->options(Role::class),
                TernaryFilter::make('is_active')
                    ->label('Status Akun')
                    ->placeholder('Semua')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
            ])
            ->defaultSort('nip')
            ->recordActions([
                EditAction::make(),
                Action::make('resetDevice')
                    ->label('Reset Device ID')
                    ->icon(Heroicon::OutlinedDevicePhoneMobile)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Reset Device ID')
                    ->modalDescription('Device ID dan sesi login karyawan di HP lama akan dihapus. Karyawan harus login ulang dan akan terdaftar di HP barunya.')
                    ->modalSubmitActionLabel('Ya, Reset')
                    ->visible(fn (Employee $record): bool => filled($record->device_id))
                    ->action(function (Employee $record): void {
                        $record->update(['device_id' => null, 'fcm_token' => null]);
                        $record->tokens()->delete();

                        Notification::make()
                            ->title('Device ID berhasil direset')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
