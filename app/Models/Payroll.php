<?php

namespace App\Models;

use App\Enums\PayrollStatus;
use App\Enums\SalaryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payroll extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'salary_type' => SalaryType::class,
            'status' => PayrollStatus::class,
            'details' => 'array',
            'published_at' => 'datetime',
            'salary_amount' => 'decimal:2',
            'base_pay' => 'decimal:2',
            'overtime_pay' => 'decimal:2',
            'late_deduction' => 'decimal:2',
            'absent_deduction' => 'decimal:2',
            'additional_amount' => 'decimal:2',
            'other_deduction' => 'decimal:2',
            'net_salary' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'generated_by');
    }
}
