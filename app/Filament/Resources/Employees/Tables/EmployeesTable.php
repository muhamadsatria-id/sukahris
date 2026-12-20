<?php

namespace App\Filament\Resources\Employees\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('profile_photo')->label('Foto')->disk('public')->circular(),
                TextColumn::make('nip')->label('NIP')->searchable()->sortable()->placeholder('-'),
                TextColumn::make('full_name')->label('Nama Lengkap')->searchable()->sortable(),
                TextColumn::make('department.name')->label('Divisi')->sortable()->toggleable(),
                TextColumn::make('position.name')->label('Jabatan')->sortable()->toggleable(),
                TextColumn::make('employmentStatus.name')->label('Status Karyawan')->badge(),
                TextColumn::make('role.name')->label('Role')->badge()->toggleable(),
                TextColumn::make('attendance_mode')->label('Mode Absen')->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')->label('Email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')->label('No. HP')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('whatsapp')->label('WhatsApp')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('join_date')->label('Tanggal Masuk')->date('d M Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('department_id')->label('Divisi')->relationship('department', 'name')->searchable()->preload(),
                SelectFilter::make('employment_status_id')->label('Status Karyawan')->relationship('employmentStatus', 'name')->searchable()->preload(),
                SelectFilter::make('attendance_mode')->label('Mode Lokasi Absen')->options(\App\Enums\AttendanceMode::class),
                SelectFilter::make('role_id')->label('Role')->relationship('role', 'name'),
                TernaryFilter::make('is_active')->label('Status Akun')->placeholder('Semua')->trueLabel('Aktif')->falseLabel('Nonaktif'),
            ])
            ->defaultSort('full_name')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('whatsapp')
                        ->label('Kirim WhatsApp')
                        ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                        ->url(fn ($record): ?string => $record->whatsapp_url)
                        ->openUrlInNewTab()
                        ->visible(fn ($record): bool => filled($record->whatsapp_url)),
                    Action::make('riwayatCuti')
                        ->label('Riwayat Izin & Cuti')
                        ->icon(Heroicon::OutlinedClipboardDocumentList)
                        ->url(fn ($record): string => \App\Filament\Resources\LeaveReports\LeaveReportResource::getUrl('index', ['filters' => ['employee_id' => ['value' => $record->getKey()]]])),
                    Action::make('riwayatLembur')
                        ->label('Riwayat Lembur')
                        ->icon(Heroicon::OutlinedMoon)
                        ->url(fn ($record): string => \App\Filament\Resources\Overtimes\OvertimeResource::getUrl('index', ['filters' => ['employee_id' => ['value' => $record->getKey()]]])),
                    Action::make('absensi')
                        ->label('Riwayat Absensi')
                        ->icon(Heroicon::OutlinedFingerPrint)
                        ->url(fn ($record): string => \App\Filament\Resources\Attendances\AttendanceResource::getUrl('index', ['filters' => ['employee_id' => ['value' => $record->getKey()]]])),
                    Action::make('kalenderAbsensi')
                        ->label('Kalender Absensi')
                        ->icon(Heroicon::OutlinedCalendar)
                        ->url(fn ($record): string => \App\Filament\Pages\KalenderAbsensi::getUrl().'?karyawan='.$record->getKey()),
                    Action::make('logAktivitas')
                        ->label('Log Aktivitas')
                        ->icon(Heroicon::OutlinedQueueList)
                        ->url(fn ($record): string => \App\Filament\Resources\ActivityLogs\ActivityLogResource::getUrl('index', ['filters' => ['employee_id' => ['value' => $record->getKey()]]])),
                    Action::make('menuMobile')
                        ->label('Atur Fitur Aplikasi')
                        ->icon(Heroicon::OutlinedDevicePhoneMobile)
                        ->url(fn ($record): string => \App\Filament\Resources\FeatureRules\FeatureRuleResource::getUrl('create', ['employee' => $record->getKey()])),
                    Action::make('resetWajah')
                        ->label('Reset Data Wajah')
                        ->icon(Heroicon::OutlinedFaceSmile)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Reset data wajah?')
                        ->modalDescription('Data wajah karyawan dikosongkan sehingga ia bisa mendaftarkan wajah ulang lewat aplikasi mobile.')
                        ->visible(fn ($record): bool => filled($record->face_embedding) && (bool) auth()->user()?->can('employees.reset_device'))
                        ->action(function ($record): void {
                            $record->update(['face_embedding' => null]);
                            Notification::make()->title('Data wajah direset')->success()->send();
                        }),
                    Action::make('resetDevice')
                        ->label('Reset Device ID')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Reset Device ID')
                        ->modalDescription('Device ID dan sesi login karyawan di HP lama akan dihapus. Karyawan harus login ulang dan akan terdaftar di HP barunya.')
                        ->modalSubmitActionLabel('Ya, Reset')
                        ->visible(fn ($record): bool => filled($record->device_id) && (bool) auth()->user()?->can('employees.reset_device'))
                        ->action(function ($record): void {
                            $record->update(['device_id' => null, 'fcm_token' => null]);
                            $record->tokens()->delete();
                            Notification::make()->title('Device ID berhasil direset')->success()->send();
                        }),
                    \App\Support\DeletionGuard::deleteAction(),
                ])->tooltip('Aksi'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    \App\Support\DeletionGuard::bulkAction(),
                ]),
            ]);
    }
}
