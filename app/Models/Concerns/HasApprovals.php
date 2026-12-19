<?php

namespace App\Models\Concerns;

use App\Models\ApprovalLog;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Dipakai oleh model yang butuh persetujuan: Leave, Overtime, AttendanceCorrection.
 */
trait HasApprovals
{
    public function approvalLogs(): MorphMany
    {
        return $this->morphMany(ApprovalLog::class, 'approvable')->orderBy('level');
    }
}
