<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_shift_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_shift_id')->constrained('work_shifts')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // ISO-8601: 1 = Senin ... 7 = Minggu
            $table->boolean('is_working_day')->default(true);
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(0);
            $table->unsignedSmallInteger('max_late_minutes')->nullable(); // lewat batas ini: absen masuk terkunci / alpa
            $table->boolean('auto_checkin_radius')->default(false);
            $table->boolean('auto_checkout_enabled')->default(false);
            $table->timestamps();

            $table->unique(['work_shift_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_shift_details');
    }
};
