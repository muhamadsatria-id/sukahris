<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    private const SKIP = ['ActivityLog', 'LocationLog', 'SystemSetting'];

    private const MASK = ['password', 'remember_token', 'fcm_token', 'face_embedding'];

    private const MODULES = [
        'Employee' => 'Karyawan', 'Department' => 'Divisi', 'Position' => 'Jabatan', 'EmploymentStatus' => 'Status Karyawan',
        'Bank' => 'Bank', 'WorkLocation' => 'Lokasi Kerja', 'WorkShift' => 'Jadwal Kerja', 'WorkShiftDetail' => 'Detail Jadwal',
        'Holiday' => 'Hari Libur', 'LeaveType' => 'Jenis Izin & Cuti', 'Leave' => 'Izin & Cuti', 'Overtime' => 'Lembur',
        'Attendance' => 'Absensi', 'AttendanceCorrection' => 'Absen Susulan', 'Payroll' => 'Penggajian',
        'ApprovalRule' => 'Aturan Approval', 'Role' => 'Role & Hak Akses', 'FeatureRule' => 'Aturan Fitur', 'ApprovalLog' => 'Approval', 'AppSetting' => 'Pengaturan Aplikasi Mobile',
        'PayrollSetting' => 'Pengaturan Penggajian',
    ];

    public static function log(string $action, string $description, ?Model $subject = null, array $properties = [], ?string $module = null): void
    {
        try {
            $user = auth()->user();

            ActivityLog::query()->create([
                'employee_id' => $user?->getAuthIdentifier(),
                'action' => $action,
                'module' => $module,
                'description' => $description,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
                'ip_address' => request()?->ip(),
                'user_agent' => substr((string) request()?->userAgent(), 0, 500),
            ]);
        } catch (\Throwable) {
            // pencatatan log tidak boleh mengganggu proses utama
        }
    }

    public static function model(string $event, Model $model): void
    {
        $name = class_basename($model);

        if (app()->runningInConsole() || in_array($name, self::SKIP, true) || ! str_starts_with($model::class, 'App\\Models\\')) {
            return;
        }

        $module = self::MODULES[$name] ?? $name;
        $label = $model->getAttribute('full_name') ?? $model->getAttribute('name') ?? $model->getAttribute('title') ?? ('#'.$model->getKey());
        $props = [];

        if ($event === 'updated') {
            $changes = collect($model->getChanges())->except(['updated_at', 'remember_token']);

            if ($changes->isEmpty()) {
                return;
            }

            $props = [
                'old' => $changes->mapWithKeys(fn ($v, $k) => [$k => self::value($k, $model->getOriginal($k))])->all(),
                'new' => $changes->mapWithKeys(fn ($v, $k) => [$k => self::value($k, $v)])->all(),
            ];
        } else {
            $props = ['attributes' => collect($model->getAttributes())->except(['created_at', 'updated_at'])
                ->mapWithKeys(fn ($v, $k) => [$k => self::value($k, $v)])->all()];
        }

        $verb = ['created' => 'Menambahkan', 'updated' => 'Mengubah', 'deleted' => 'Menghapus'][$event] ?? $event;

        self::log($event, "{$verb} {$module}: {$label}", $model, $props, $module);
    }

    private static function value(string $key, mixed $value): mixed
    {
        if (in_array($key, self::MASK, true)) {
            return '••••••';
        }

        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if (is_string($value) && mb_strlen($value) > 200) {
            return mb_substr($value, 0, 200).'…';
        }

        return is_scalar($value) || $value === null ? $value : json_encode($value);
    }
}
