<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            // Satu baris saja (singleton). Akses lewat AppSetting::current().
            $table->id();
            $table->boolean('show_attendance')->default(true);
            $table->boolean('show_auto_attendance')->default(true);
            $table->boolean('show_late_submission')->default(true);
            $table->boolean('show_leave_permission')->default(true);
            $table->boolean('show_overtime')->default(true);
            $table->boolean('show_payslip')->default(true);
            $table->boolean('show_activity_log')->default(true);
            $table->boolean('require_face_recognition')->default(true);
            $table->boolean('block_mock_location')->default(true);
            $table->unsignedTinyInteger('max_days_late_submission')->default(3);
            $table->unsignedTinyInteger('max_days_overtime_submission')->default(3);
            $table->string('min_android_version')->default('1.0.0');
            $table->string('min_ios_version')->default('1.0.0');
            $table->boolean('maintenance_mode')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};
