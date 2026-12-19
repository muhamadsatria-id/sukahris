<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->unsignedTinyInteger('period_month');
            $table->unsignedSmallInteger('period_year');

            // snapshot skema gaji saat generate
            $table->string('salary_type');
            $table->decimal('salary_amount', 15, 2)->default(0);

            // rekap absensi
            $table->unsignedSmallInteger('total_work_days')->default(0);
            $table->unsignedInteger('total_work_minutes')->default(0);
            $table->unsignedSmallInteger('late_count')->default(0);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedSmallInteger('absent_days')->default(0);
            $table->unsignedInteger('overtime_minutes')->default(0);

            // komponen gaji
            $table->decimal('base_pay', 15, 2)->default(0);
            $table->decimal('overtime_pay', 15, 2)->default(0);
            $table->decimal('late_deduction', 15, 2)->default(0);
            $table->decimal('absent_deduction', 15, 2)->default(0);
            $table->decimal('additional_amount', 15, 2)->default(0); // bonus / tunjangan manual
            $table->decimal('other_deduction', 15, 2)->default(0);   // kasbon dll
            $table->decimal('net_salary', 15, 2)->default(0);
            $table->text('adjustment_notes')->nullable();
            $table->json('details')->nullable();

            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->unique(['employee_id', 'period_month', 'period_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
