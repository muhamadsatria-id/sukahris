<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkShift extends Model
{
    protected $guarded = [];

    public function details(): HasMany
    {
        return $this->hasMany(WorkShiftDetail::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
