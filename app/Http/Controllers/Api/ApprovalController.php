<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiException;
use App\Support\Api\ApiFormat;
use App\Support\Api\ApiResponse;
use App\Enums\ApprovalStatus;
use App\Models\ApprovalLog;
use App\Models\AttendanceCorrection;
use App\Models\Leave;
use App\Models\Overtime;
use App\Support\ApprovalFlow;
use App\Support\ApprovalService;
use App\Support\OvertimeService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Approval Inbox untuk atasan/approver: izin & cuti, lembur, absen susulan. */
class ApprovalController extends Controller
{
    use ApiResponse;

    private const TYPES = ['leave' => Leave::class, 'overtime' => Overtime::class, 'attendance_correction' => AttendanceCorrection::class];

    public function count(Request $request): JsonResponse
    {
        $counts = [];
        foreach (self::TYPES as $key => $class) {
            $counts[$key] = count(ApprovalFlow::pendingIdsFor($request->user(), $class));
        }

        return $this->ok($counts + ['total' => array_sum($counts)]);
    }

    /** ?type=leave|overtime|attendance_correction (kosong = semua) &status=pending|done */
    public function index(Request $request): JsonResponse
    {
        $e = $request->user();
        $type = $request->query('type');
        abort_if($type && ! isset(self::TYPES[$type]), 422, 'Jenis tidak dikenal.');

        if ($request->query('status', 'pending') === 'done') {
            $logs = ApprovalLog::query()->with('approvable.employee')->where('approver_id', $e->id)->latest('action_at')->limit(50)->get();

            return $this->ok($logs->filter(fn ($l) => $l->approvable)->map(fn ($l) => $this->item($l->approvable) + [
                'my_action' => $l->status?->value, 'my_notes' => $l->notes, 'my_action_at' => $l->action_at?->toIso8601String(),
            ])->values());
        }

        $items = collect();
        foreach (self::TYPES as $key => $class) {
            if ($type && $type !== $key) {
                continue;
            }

            $ids = ApprovalFlow::pendingIdsFor($e, $class);
            $class::query()->with('employee')->whereIn('id', $ids)->get()->each(fn ($m) => $items->push($this->item($m)));
        }

        return $this->ok($items->sortByDesc('created_at')->values());
    }

    public function show(Request $request, string $type, int $id): JsonResponse
    {
        $model = $this->find($type, $id);

        return $this->ok($this->item($model) + [
            'can_act' => ApprovalFlow::canAct($request->user(), $model),
            'flow' => ApprovalFlow::rules($model)->map(fn ($r) => [
                'level' => $r->approval_level, 'approver' => $r->approver?->full_name, 'mandatory' => (bool) $r->is_mandatory,
                'done' => in_array((int) $r->approval_level, ApprovalFlow::approvedLevels($model), true),
            ])->values(),
        ]);
    }

    public function approve(Request $request, string $type, int $id): JsonResponse
    {
        $data = $request->validate(['notes' => 'nullable|string|max:500']);

        return $this->decide($this->find($type, $id), ApprovalStatus::Approved, $data['notes'] ?? null);
    }

    public function reject(Request $request, string $type, int $id): JsonResponse
    {
        $data = $request->validate(['notes' => 'required|string|max:500']);

        return $this->decide($this->find($type, $id), ApprovalStatus::Rejected, $data['notes']);
    }

    private function decide(Model $model, ApprovalStatus $status, ?string $notes): JsonResponse
    {
        try {
            $final = ApprovalService::decide($model, $status, $notes);
        } catch (\RuntimeException $e) {
            throw new ApiException($e->getMessage(), 403, 'NOT_ALLOWED');
        }

        return $this->ok(['final' => $final, 'status' => $model->refresh()->status?->value], $final
            ? ($status === ApprovalStatus::Approved ? 'Pengajuan disetujui' : 'Pengajuan ditolak')
            : 'Persetujuan Anda dicatat, menunggu level berikutnya');
    }

    private function find(string $type, int $id): Model
    {
        $class = self::TYPES[$type] ?? null;
        abort_unless($class, 404);

        return $class::query()->with('employee')->findOrFail($id);
    }

    private function item(Model $m): array
    {
        $base = ['type' => array_search($m::class, self::TYPES, true), 'id' => $m->id, 'employee' => $m->employee?->full_name, 'employee_id' => $m->employee_id,
            'created_at' => $m->created_at?->toIso8601String(), 'status' => $m->status?->value, 'status_label' => $m->status?->label()];

        return $base + match (true) {
            $m instanceof Leave => ['title' => $m->leaveType?->name ?? 'Izin/Cuti', 'subtitle' => $m->start_date?->translatedFormat('d M').' – '.$m->end_date?->translatedFormat('d M Y').' ('.(float) $m->total_days.' hari)',
                'reason' => $m->reason, 'attachment' => ApiFormat::url($m->attachment)],
            $m instanceof Overtime => ['title' => 'Lembur '.$m->date?->translatedFormat('d M Y'), 'subtitle' => ($m->start_at?->format('H:i') ?? '-').' – '.($m->end_at?->format('H:i') ?? '-').' ('.OvertimeService::format((int) $m->total_minutes).')',
                'reason' => $m->description, 'attachment' => ApiFormat::url($m->start_photo), 'approval_deadline' => $m->expires_at?->toIso8601String()],
            default => ['title' => 'Absen susulan '.$m->attendance_date?->translatedFormat('d M Y'), 'subtitle' => $m->type?->label().' '.($m->check_in_time ? substr((string) $m->check_in_time, 0, 5) : '').' '.($m->check_out_time ? substr((string) $m->check_out_time, 0, 5) : ''),
                'reason' => $m->reason, 'attachment' => ApiFormat::url($m->evidence_photo)],
        };
    }
}
