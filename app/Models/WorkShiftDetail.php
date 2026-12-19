<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkShiftDetail extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_working_day' => 'boolean',
            'auto_checkin_radius' => 'boolean',
            'auto_checkout_enabled' => 'boolean',
            'late_tolerance_minutes' => 'integer',
            'max_late_minutes' => 'integer',
        ];
    }

    public function workShift(): BelongsTo
    {
        return $this->belongsTo(WorkShift::class);
    }
}
