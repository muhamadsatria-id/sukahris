<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->decimal('quota_deducted', 5, 1)->default(0)->after('total_days'); // kuota yang benar-benar terpotong
        });

        Schema::table('leave_types', function (Blueprint $table) {
            $table->boolean('count_calendar_days')->default(false)->after('is_paid'); // hitung hari kalender, bukan hari kerja
        });

        Schema::create('leave_accruals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('period_key', 10);          // 2026 (tahunan) atau 2026-03 (bulanan)
            $table->decimal('days', 5, 1)->default(0);
            $table->decimal('balance_after', 5, 1)->default(0);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'period_key']);
        });

        // isi quota_deducted untuk cuti yang sudah disetujui sebelumnya
        DB::table('leaves')
            ->join('leave_types', 'leaves.leave_type_id', '=', 'leave_types.id')
            ->where('leaves.status', 'approved')
            ->where('leave_types.deduct_annual_quota', true)
            ->update(['leaves.quota_deducted' => DB::raw('leaves.total_days')]);
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_accruals');

        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn('count_calendar_days');
        });

        Schema::table('leaves', function (Blueprint $table) {
            $table->dropColumn('quota_deducted');
        });
    }
};
