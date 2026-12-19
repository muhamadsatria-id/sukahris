<?php

namespace App\Support;

use App\Models\Bank;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmploymentStatus;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\WorkLocation;
use App\Models\WorkShift;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Mencegah penghapusan data yang masih dipakai, dengan pesan yang jelas (bukan error database). */
class DeletionGuard
{
    private const RELATIONS = [
        Department::class => ['employees' => 'karyawan'],
        Position::class => ['employees' => 'karyawan'],
        EmploymentStatus::class => ['employees' => 'karyawan'],
        WorkLocation::class => ['employees' => 'karyawan'],
        WorkShift::class => ['employees' => 'karyawan'],
        LeaveType::class => ['leaves' => 'pengajuan izin/cuti'],
        Employee::class => [
            'attendances' => 'data absensi', 'leaves' => 'pengajuan izin/cuti', 'overtimes' => 'data lembur',
            'payrolls' => 'slip gaji', 'attendanceCorrections' => 'pengajuan absen susulan',
        ],
    ];

    public static function message(Model $record): ?string
    {
        $parts = [];

        if ($record instanceof Bank) {
            $n = Employee::query()->where('bank_name', $record->name)->count();
            $n > 0 && $parts[] = "{$n} karyawan";
        }

        foreach (self::RELATIONS[$record::class] ?? [] as $relation => $label) {
            $n = $record->{$relation}()->count();
            $n > 0 && $parts[] = "{$n} {$label}";
        }

        if ($parts === []) {
            return null;
        }

        $hint = $record instanceof Employee
            ? 'Nonaktifkan akun karyawan sebagai gantinya agar riwayat tetap tersimpan.'
            : 'Pindahkan atau hapus data terkait lebih dulu.';

        return 'Data ini masih dipakai oleh '.implode(', ', $parts).'. '.$hint;
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()->before(function (DeleteAction $action, Model $record): void {
            if ($message = self::message($record)) {
                Notification::make()->title('Tidak bisa dihapus')->body($message)->danger()->send();
                $action->cancel();
            }
        });
    }

    public static function bulkAction(): DeleteBulkAction
    {
        return DeleteBulkAction::make()->before(function (DeleteBulkAction $action, Collection $records): void {
            $blocked = $records->filter(fn (Model $r) => self::message($r) !== null);

            if ($blocked->isNotEmpty()) {
                Notification::make()
                    ->title($blocked->count().' data tidak bisa dihapus')
                    ->body('Sebagian data masih dipakai oleh data lain. Hapus satu per satu untuk melihat penyebabnya.')
                    ->danger()->send();
                $action->cancel();
            }
        });
    }
}
