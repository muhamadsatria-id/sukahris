<?php

namespace App\Support\Api;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Overtime;
use Illuminate\Support\Facades\Storage;

/** Bentuk data yang dikirim ke aplikasi mobile. */
class ApiFormat
{
    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    private static function v(mixed $enum): mixed
    {
        return $enum instanceof \BackedEnum ? $enum->value : $enum;
    }

    public static function employee(Employee $e): array
    {
        $e->loadMissing(['department', 'position', 'employmentStatus', 'workShift', 'workLocation']);
        $loc = $e->workLocation;

        return [
            'id' => $e->id, 'nip' => $e->nip, 'full_name' => $e->full_name, 'email' => $e->email,
            'phone' => $e->phone, 'whatsapp' => $e->whatsapp_same_as_phone ? $e->phone : $e->whatsapp,
            'gender' => self::v($e->gender), 'birth_date' => $e->birth_date?->toDateString(),
            'department' => $e->department?->name, 'position' => $e->position?->name, 'employment_status' => $e->employmentStatus?->name,
            'profile_photo' => self::url($e->profile_photo), 'face_registered' => filled($e->face_embedding),
            'attendance_mode' => self::v($e->attendance_mode), 'is_approver' => (bool) $e->is_approver,
            'join_date' => $e->join_date?->toDateString(), 'annual_leave_quota' => (float) $e->annual_leave_quota,
            'work_location' => $loc ? ['id' => $loc->id, 'name' => $loc->name, 'latitude' => (float) $loc->latitude, 'longitude' => (float) $loc->longitude, 'radius_m' => (int) $loc->radius_meter] : null,
            'work_shift' => $e->workShift?->name,
        ];
    }

    public static function attendance(?Attendance $a): ?array
    {
        if (! $a) {
            return null;
        }

        return [
            'id' => $a->id, 'date' => $a->date?->toDateString(), 'status' => self::v($a->status), 'status_label' => $a->status?->label(),
            'check_in_at' => $a->check_in_at?->toIso8601String(), 'check_out_at' => $a->check_out_at?->toIso8601String(),
            'check_in_photo' => self::url($a->check_in_photo), 'check_out_photo' => self::url($a->check_out_photo),
            'check_in_method' => self::v($a->check_in_method), 'check_out_method' => self::v($a->check_out_method),
            'late_minutes' => (int) $a->late_minutes, 'work_minutes' => (int) $a->work_minutes,
            'is_mock_location' => (bool) $a->is_mock_location, 'notes' => $a->notes,
        ];
    }

    public static function leave(Leave $l): array
    {
        return [
            'id' => $l->id, 'type' => ['id' => $l->leaveType?->id, 'code' => $l->leaveType?->code, 'name' => $l->leaveType?->name],
            'start_date' => $l->start_date?->toDateString(), 'end_date' => $l->end_date?->toDateString(), 'total_days' => (float) $l->total_days,
            'reason' => $l->reason, 'attachment' => self::url($l->attachment),
            'status' => self::v($l->status), 'status_label' => $l->status?->label(),
            'created_at' => $l->created_at?->toIso8601String(), 'processed_at' => $l->processed_at?->toIso8601String(),
        ];
    }

    public static function overtime(Overtime $o): array
    {
        return [
            'id' => $o->id, 'date' => $o->date?->toDateString(), 'source' => $o->source,
            'start_at' => $o->start_at?->toIso8601String(), 'end_at' => $o->end_at?->toIso8601String(),
            'total_minutes' => (int) $o->total_minutes, 'is_ongoing' => $o->isOngoing(),
            'description' => $o->description, 'start_photo' => self::url($o->start_photo), 'end_photo' => self::url($o->end_photo),
            'status' => self::v($o->status), 'status_label' => $o->isOngoing() ? 'Berlangsung' : $o->status?->label(),
            'approval_deadline' => $o->expires_at?->toIso8601String(), 'created_at' => $o->created_at?->toIso8601String(),
        ];
    }

    public static function correction(AttendanceCorrection $c): array
    {
        return [
            'id' => $c->id, 'attendance_date' => $c->attendance_date?->toDateString(), 'type' => self::v($c->type), 'type_label' => $c->type?->label(),
            'check_in_time' => $c->check_in_time ? substr((string) $c->check_in_time, 0, 5) : null,
            'check_out_time' => $c->check_out_time ? substr((string) $c->check_out_time, 0, 5) : null,
            'reason' => $c->reason, 'evidence_photo' => self::url($c->evidence_photo),
            'status' => self::v($c->status), 'status_label' => $c->status?->label(), 'created_at' => $c->created_at?->toIso8601String(),
        ];
    }
}
