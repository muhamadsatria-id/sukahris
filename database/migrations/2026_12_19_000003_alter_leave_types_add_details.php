<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->string('code', 20)->nullable()->unique()->after('id');
            $table->string('duration_text')->nullable()->after('name');          // jatah / durasi
            $table->text('description')->nullable()->after('duration_text');     // keterangan / syarat
            $table->string('gender_restriction')->nullable()->after('is_paid');  // male | female | null
            $table->unsignedSmallInteger('min_service_months')->nullable()->after('gender_restriction');
        });
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'duration_text', 'description', 'gender_restriction', 'min_service_months']);
        });
    }
};
