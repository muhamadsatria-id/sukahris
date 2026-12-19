<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Models\Concerns\HasApprovals;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Leave extends Model
{
    use HasApprovals;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'total_days' => 'decimal:1',
            'quota_deducted' => 'decimal:1',
            'status' => ApprovalStatus::class,
            'processed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Menghapus pengajuan yang sudah memotong kuota => kuota dikembalikan.
        static::deleting(function (self $leave) {
            if ((float) $leave->quota_deducted > 0) {
                $leave->employee()->increment('annual_leave_quota', (float) $leave->quota_deducted);
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }
}
