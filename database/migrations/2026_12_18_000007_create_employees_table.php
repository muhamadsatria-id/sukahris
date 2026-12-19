<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            // --- Akun & hak akses
            $table->id();
            $table->string('nip')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('employee')->index();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_approver')->default(false);
            $table->json('mobile_menu_overrides')->nullable();

            // --- Biodata pribadi
            $table->string('full_name');
            $table->string('gender')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('marital_status')->nullable();
            $table->string('religion')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();

            // --- Foto & biometrik
            $table->string('profile_photo')->nullable();
            $table->string('face_photo')->nullable();
            $table->longText('face_embedding')->nullable(); // JSON vektor wajah dari Flutter ML Kit

            // --- Kepegawaian & lokasi absen
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
            $table->string('employment_status')->default('permanent');
            $table->foreignId('work_shift_id')->nullable()->constrained('work_shifts')->nullOnDelete();
            $table->string('attendance_mode')->default('wfo');
            $table->foreignId('work_location_id')->nullable()->constrained('work_locations')->nullOnDelete();
            $table->date('join_date')->nullable();
            $table->date('contract_end_date')->nullable();
            $table->date('resign_date')->nullable();
            $table->decimal('annual_leave_quota', 5, 1)->default(12);

            // --- Penggajian & rekening
            $table->string('salary_type')->default('monthly');
            $table->decimal('salary_amount', 15, 2)->default(0);
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_account_name')->nullable();

            // --- Perangkat mobile
            $table->text('fcm_token')->nullable();
            $table->string('device_id')->nullable()->index();

            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
