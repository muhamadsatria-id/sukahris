<?php

namespace App\Models;

use App\Enums\ApprovalModule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ApprovalRule extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'module_type' => ApprovalModule::class,
            'is_mandatory' => 'boolean',
            'approval_level' => 'integer',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approver_id');
    }

    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    // target_type: 'employee' | 'department' (lihat MorphMapServiceProvider)
}
