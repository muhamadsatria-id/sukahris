<?php

namespace App\Support;

use App\Models\ApprovalLog;
use App\Models\ApprovalRule;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Overtime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Menentukan alur approval sebuah pengajuan.
 * Prioritas aturan: (karyawan + jenis) > (karyawan + semua) > (divisi + jenis) > (divisi + semua).
 * Level "wajib" harus disetujui berurutan; level non-wajib boleh dilewati.
 */
class ApprovalFlow
{
    private const MODULES = [
        Leave::class => 'leave',
        Overtime::class => 'overtime',
        AttendanceCorrection::class => 'attendance_correction',
    ];

    /** hak akses "setujui" tiap modul bila belum ada aturan approval */
    private const PERMISSIONS = ['leave' => 'leaves.approve', 'attendance_correction' => 'attendance_corrections.approve', 'overtime' => 'overtimes.approve'];

    public static function module(Model $request): string
    {
        return self::MODULES[$request::class] ?? 'all';
    }

    /** @return Collection<int, ApprovalRule> terurut level */
    public static function rules(Model $request): Collection
    {
        $module = self::module($request);
        $employeeId = $request->getAttribute('employee_id');
        $departmentId = $request->employee?->department_id;

        foreach ([['employee', $employeeId, $module], ['employee', $employeeId, 'all'], ['department', $departmentId, $module], ['department', $departmentId, 'all']] as [$type, $id, $mod]) {
            if (! $id) {
                continue;
            }

            $rules = ApprovalRule::query()->with('approver')
                ->where('target_type', $type)->where('target_id', $id)->where('module_type', $mod)
                ->orderBy('approval_level')->get();

            if ($rules->isNotEmpty()) {
                return $rules;
            }
        }

        return collect();
    }

    /** @return list<int> level yang sudah disetujui (tanpa override admin) */
    public static function approvedLevels(Model $request): array
    {
        return ApprovalLog::query()
            ->where('approvable_type', $request->getMorphClass())->where('approvable_id', $request->getKey())
            ->where('status', 'approved')->where('level', '>', 0)
            ->pluck('level')->map(fn ($l) => (int) $l)->all();
    }

    /** Level yang saat ini boleh diproses oleh $user. */
    public static function actableRules(Model $request, ?Employee $user): Collection
    {
        if (! $user) {
            return collect();
        }

        $rules = self::rules($request);
        $done = self::approvedLevels($request);

        return $rules->filter(function (ApprovalRule $rule) use ($user, $rules, $done) {
            if ((int) $rule->approver_id !== (int) $user->getKey() || in_array((int) $rule->approval_level, $done, true)) {
                return false;
            }

            return $rules->where('is_mandatory', true)->where('approval_level', '<', $rule->approval_level)
                ->every(fn (ApprovalRule $r) => in_array((int) $r->approval_level, $done, true));
        })->values();
    }

    public static function canAct(?Employee $user, Model $request): bool
    {
        if (! $user || (($request->status?->value ?? $request->status) !== 'pending')) {
            return false;
        }

        if ($request instanceof \App\Models\Overtime && $request->isOngoing()) {
            return false; // lembur belum selesai
        }

        if ($user->can('approval_rules.override')) {
            return true;
        }

        if (self::rules($request)->isEmpty()) {
            $permission = self::PERMISSIONS[self::module($request)] ?? null;

            return $permission ? (bool) $user->can($permission) : false;
        }

        return self::actableRules($request, $user)->isNotEmpty();
    }

    /** @return list<int|string> ID pengajuan pending yang menunggu giliran $user */
    public static function pendingIdsFor(?Employee $user, string $modelClass): array
    {
        if (! $user) {
            return [];
        }

        return $modelClass::query()->with('employee')->where('status', 'pending')->get()
            ->filter(fn (Model $r) => self::canAct($user, $r))
            ->pluck('id')->all();
    }
}
