<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_settings', function (Blueprint $table) {
            // Satu baris saja (singleton). Akses lewat PayrollSetting::current().
            $table->id();
            $table->string('overtime_rate_type')->default('multiplier');
            $table->decimal('overtime_rate_amount', 12, 2)->default(1.5);
            $table->string('late_deduction_type')->default('none');
            $table->decimal('late_deduction_amount', 12, 2)->default(0);
            $table->decimal('absent_deduction_amount', 12, 2)->default(0);
            // usulan: pembagi untuk konversi gaji bulanan -> harian -> per jam (poin terbuka #1)
            $table->unsignedTinyInteger('work_days_per_month')->default(22);
            $table->unsignedTinyInteger('work_hours_per_day')->default(8);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_settings');
    }
};
