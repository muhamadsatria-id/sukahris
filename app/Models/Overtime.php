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
            'total_minutes' => 'integer',
            'estimated_amount' => 'decimal:2',
            'status' => ApprovalStatus::class,
            'processed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
