<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiException;
use App\Support\Api\ApiFormat;
use App\Support\Api\ApiResponse;
use App\Enums\ApprovalStatus;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Support\ActivityLogger;
use App\Support\ApprovalFlow;
use App\Support\LeaveRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LeaveController extends Controller
{
    use ApiResponse;

    public function types(Request $request): JsonResponse
    {
        $e = $request->user();
        $gender = $e->gender?->value;

        $items = LeaveType::query()->where('is_active', true)->orderBy('code')->get()
            ->filter(fn (LeaveType $t) => ! $t->gender_restriction || $t->gender_restriction === $gender)
            ->map(fn (LeaveType $t) => [
                'id' => $t->id, 'code' => $t->code, 'name' => $t->name, 'duration_text' => $t->duration_text, 'description' => $t->description,
                'deduct_annual_quota' => (bool) $t->deduct_annual_quota, 'is_paid' => (bool) $t->is_paid, 'require_attachment' => (bool) $t->require_attachment,
                'max_days_per_request' => $t->max_days_per_request, 'min_days_before' => $t->min_days_before_annual_leave,
                'max_days_after' => $t->max_days_after_sick_leave, 'count_calendar_days' => (bool) $t->count_calendar_days,
            ])->values();

        return $this->ok($items);
    }

    public function balance(Request $request): JsonResponse
    {
        $e = $request->user();

        return $this->ok([
            'annual_leave_quota' => (float) $e->annual_leave_quota,
            'pending_days' => (float) Leave::query()->where('employee_id', $e->id)->where('status', 'pending')->sum('total_days'),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $this->feature($request->user(), 'show_leave_permission', 'Izin & cuti');

        $rows = Leave::query()->with('leaveType')->where('employee_id', $request->user()->id)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(20);

        return $this->ok([
            'items' => $rows->getCollection()->map(fn ($l) => ApiFormat::leave($l))->values(),
            'meta' => ['page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()],
        ]);
    }

    /** Pratinjau jumlah hari efektif & pelanggaran aturan tanpa menyimpan. */
    public function preview(Request $request): JsonResponse
    {
        [$e, $type, $start, $end, $days] = $this->parse($request);
        $errors = LeaveRules::check($e, $type, $start, $end, $days, $request->hasFile('attachment') || $request->boolean('has_attachment'));

        return $this->ok(['total_days' => $days, 'valid' => $errors === [], 'errors' => $errors]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->feature($request->user(), 'show_leave_permission', 'Izin & cuti');
        [$e, $type, $start, $end, $days] = $this->parse($request);

        $errors = LeaveRules::check($e, $type, $start, $end, $days, $request->hasFile('attachment'));
        if ($errors) {
            throw new ApiException($errors[0], 422, 'RULE_VIOLATION', $errors);
        }

        $leave = Leave::query()->create([
            'employee_id' => $e->id, 'leave_type_id' => $type->id,
            'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(), 'total_days' => $days,
            'reason' => $request->input('reason'),
            'attachment' => $request->hasFile('attachment') ? $request->file('attachment')->store('izin-cuti', 'public') : null,
            'status' => ApprovalStatus::Pending,
        ]);

        return $this->ok(ApiFormat::leave($leave->load('leaveType')), 'Pengajuan terkirim', 201);
    }

    public function show(Request $request, Leave $leave): JsonResponse
    {
        abort_unless($leave->employee_id === $request->user()->id, 404);
        $leave->load(['leaveType', 'approvalLogs.approver']);

        return $this->ok(ApiFormat::leave($leave) + [
            'flow' => ApprovalFlow::rules($leave)->map(fn ($r) => [
                'level' => $r->approval_level, 'approver' => $r->approver?->full_name, 'mandatory' => (bool) $r->is_mandatory,
                'done' => in_array((int) $r->approval_level, ApprovalFlow::approvedLevels($leave), true),
            ])->values(),
            'history' => $leave->approvalLogs->map(fn ($l) => [
                'status' => $l->status?->value, 'label' => $l->status?->label(), 'by' => $l->approver?->full_name,
                'level' => (int) $l->level, 'notes' => $l->notes, 'at' => $l->action_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    /** Membatalkan pengajuan sendiri yang masih menunggu. */
    public function cancel(Request $request, Leave $leave): JsonResponse
    {
        abort_unless($leave->employee_id === $request->user()->id, 404);

        if ($leave->status !== ApprovalStatus::Pending) {
            throw new ApiException('Hanya pengajuan yang masih menunggu yang bisa dibatalkan.', 422, 'NOT_PENDING');
        }

        $leave->forceFill(['status' => ApprovalStatus::Cancelled, 'processed_at' => now()])->save();
        ActivityLogger::log('cancelled', 'Membatalkan pengajuan izin/cuti sendiri', $leave, [], 'Izin & Cuti');

        return $this->ok(ApiFormat::leave($leave->load('leaveType')), 'Pengajuan dibatalkan');
    }

    /** @return array{0:\App\Models\Employee,1:LeaveType,2:Carbon,3:Carbon,4:float} */
    private function parse(Request $request): array
    {
        $data = $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:1000',
            'half_day' => 'sometimes|boolean',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        $e = $request->user();
        $type = LeaveType::query()->findOrFail($data['leave_type_id']);
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $days = LeaveRules::daysFor($e, $type, $start, $end, ($data['half_day'] ?? false) ? 0.5 : null);

        return [$e, $type, $start, $end, $days];
    }
}
