<?php

namespace App\Support;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalLog;
use App\Models\Leave;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ApprovalService
{
    /** Menyetujui / menolak pengajuan (Leave, Overtime, AttendanceCorrection) oleh user yang sedang login. */
    public static function decide(Model $request, ApprovalStatus $status, ?string $notes = null): void
    {
        DB::transaction(function () use ($request, $status, $notes) {
            $previous = $request->status;
            $level = (int) ApprovalLog::query()
                ->where('approvable_type', $request->getMorphClass())
                ->where('approvable_id', $request->getKey())
                ->max('level') + 1;

            ApprovalLog::query()->create([
                'approvable_type' => $request->getMorphClass(),
                'approvable_id' => $request->getKey(),
                'approver_id' => auth()->id(),
                'level' => $level,
                'status' => $status,
                'notes' => $notes,
                'action_at' => now(),
            ]);

            $request->forceFill(['status' => $status, 'processed_at' => now()])->save();

            // Potong kuota cuti tahunan saat pertama kali disetujui
            if ($request instanceof Leave && $status === ApprovalStatus::Approved && $previous !== ApprovalStatus::Approved
                && $request->leaveType?->deduct_annual_quota) {
                $request->employee()->decrement('annual_leave_quota', (float) $request->total_days);
            }
        });

        $label = $status === ApprovalStatus::Approved ? 'Menyetujui' : 'Menolak';
        ActivityLogger::log($status->value, "{$label} pengajuan ".class_basename($request)." #{$request->getKey()}", $request, ['notes' => $notes], 'Approval');
    }
}
