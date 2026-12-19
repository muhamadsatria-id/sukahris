<?php

namespace App\Models;

use App\Enums\LateDeductionType;
use App\Enums\OvertimeRateType;
use Illuminate\Database\Eloquent\Model;

class PayrollSetting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'overtime_rate_type' => OvertimeRateType::class,
            'late_deduction_type' => LateDeductionType::class,
            'overtime_rate_amount' => 'decimal:2',
            'late_deduction_amount' => 'decimal:2',
            'absent_deduction_amount' => 'decimal:2',
        ];
    }

    /** Tabel ini singleton: selalu satu baris. */
    public static function current(): static
    {
        return static::query()->firstOrCreate([])->refresh();
    }
}
