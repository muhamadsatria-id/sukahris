<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('nip')->nullable()->change();
            $table->string('salary_type')->nullable()->default(null)->change();
            $table->decimal('salary_amount', 15, 2)->nullable()->default(null)->change();

            $table->string('whatsapp', 30)->nullable()->after('phone');
            $table->boolean('whatsapp_same_as_phone')->default(true)->after('whatsapp');
            $table->foreignId('employment_status_id')->nullable()->after('position_id')
                ->constrained('employment_statuses')->nullOnDelete();
        });

        // pindahkan nilai lama employment_status (string) ke tabel master
        $map = ['permanent' => 'Tetap', 'contract' => 'Kontrak', 'probation' => 'Probation', 'daily' => 'Harian Lepas', 'intern' => 'Magang'];
        foreach ($map as $slug => $name) {
            $id = DB::table('employment_statuses')->where('name', $name)->value('id')
                ?? DB::table('employment_statuses')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('employees')->where('employment_status', $slug)->update(['employment_status_id' => $id]);
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('employment_status');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('employment_status')->default('permanent');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employment_status_id');
            $table->dropColumn(['whatsapp', 'whatsapp_same_as_phone']);
        });
    }
};
