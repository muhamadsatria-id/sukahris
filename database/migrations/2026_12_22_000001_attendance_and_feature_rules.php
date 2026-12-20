<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_rules', function (Blueprint $table) {
            $table->id();
            $table->string('scope_type');                 // department | employee
            $table->unsignedBigInteger('scope_id');
            $table->string('feature');                    // kunci fitur (show_auto_attendance, dst.)
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->unique(['scope_type', 'scope_id', 'feature']);
            $table->index(['scope_type', 'scope_id']);
        });

        Schema::table('app_settings', function (Blueprint $table) {
            $table->boolean('show_overtime_attendance')->default(true)->after('show_overtime');
        });

        // pindahkan "menu yang disembunyikan per karyawan" lama ke aturan fitur
        $now = now();
        foreach (DB::table('employees')->whereNotNull('mobile_menu_overrides')->get(['id', 'mobile_menu_overrides']) as $e) {
            foreach ((array) json_decode((string) $e->mobile_menu_overrides, true) as $feature) {
                DB::table('feature_rules')->updateOrInsert(
                    ['scope_type' => 'employee', 'scope_id' => $e->id, 'feature' => $feature],
                    ['is_enabled' => false, 'created_at' => $now, 'updated_at' => $now],
                );
            }
        }
    }

    public function down(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->dropColumn('show_overtime_attendance');
        });

        Schema::dropIfExists('feature_rules');
    }
};
