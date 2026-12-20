<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Models\Concerns\HasApprovals;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Overtime extends Model
{
    use HasApprovals;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'expires_at' => 'datetime',
            'processed_at' => 'datetime',
            'total_minutes' => 'integer',
            'estimated_amount' => 'decimal:2',
            'start_latitude' => 'decimal:7',
            'start_longitude' => 'decimal:7',
            'end_latitude' => 'decimal:7',
            'end_longitude' => 'decimal:7',
            'is_mock_location' => 'boolean',
            'status' => ApprovalStatus::class,
        ];
    }

    /** Lembur sudah dimulai (absen lembur) tetapi belum diselesaikan. */
    public function isOngoing(): bool
    {
        return $this->start_at !== null && $this->end_at === null;
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
