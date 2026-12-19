<?php

namespace App\Support;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalLog;
use App\Models\Leave;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ApprovalService
{
    /**
     * Menyetujui / menolak pengajuan oleh user yang sedang login, mengikuti alur approval berjenjang.
     *
     * @return bool true jika keputusan sudah final (status pengajuan berubah), false jika masih menunggu level berikutnya
     */
    public static function decide(Model $request, ApprovalStatus $status, ?string $notes = null): bool
    {
        $user = auth()->user();

        if (! ApprovalFlow::canAct($user, $request)) {
            throw new \RuntimeException('Anda tidak berwenang memproses pengajuan ini, atau pengajuan sudah diproses.');
        }

        $final = DB::transaction(function () use ($request, $status, $notes, $user): bool {
            $rules = ApprovalFlow::rules($request);
            $actable = ApprovalFlow::actableRules($request, $user);
            $override = $actable->isEmpty(); // bertindak lewat hak akses/override, bukan sebagai approver level
            $level = $override ? 0 : (int) $actable->min('approval_level');

            ApprovalLog::query()->create([
                'approvable_type' => $request->getMorphClass(),
                'approvable_id' => $request->getKey(),
                'approver_id' => $user->getKey(),
                'level' => $level,
                'status' => $status,
                'notes' => $notes,
                'action_at' => now(),
            ]);

            if ($status === ApprovalStatus::Rejected || $override || $rules->isEmpty()) {
                $final = true;
            } else {
                $done = ApprovalFlow::approvedLevels($request);
                $mandatory = $rules->where('is_mandatory', true);
                $final = $mandatory->isEmpty() || $mandatory->every(fn ($r) => in_array((int) $r->approval_level, $done, true));
            }

            if ($final) {
                $previous = $request->status;
                $request->forceFill(['status' => $status, 'processed_at' => now()])->save();

                if ($request instanceof Leave && $status === ApprovalStatus::Approved && $previous !== ApprovalStatus::Approved
                    && $request->leaveType?->deduct_annual_quota) {
                    $request->employee()->decrement('annual_leave_quota', (float) $request->total_days);
                }
            }

            return $final;
        });

        $verb = $status === ApprovalStatus::Approved ? 'Menyetujui' : 'Menolak';
        ActivityLogger::log($status->value, "{$verb} pengajuan ".class_basename($request)." #{$request->getKey()}".($final ? '' : ' (menunggu level berikutnya)'), $request, ['notes' => $notes], 'Approval');

        return $final;
    }
}
