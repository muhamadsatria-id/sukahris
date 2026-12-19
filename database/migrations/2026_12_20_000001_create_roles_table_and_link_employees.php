<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_full_access')->default(false);
            $table->boolean('is_system')->default(false);
            $table->json('permissions')->nullable();
            $table->timestamps();
        });

        $now = now();
        $ids = [];
        foreach ([
            ['Super Admin', 'super_admin', true],
            ['Admin/HR', 'admin', true],
            ['Atasan/Approver', 'approver', false],
            ['Karyawan', 'employee', false],
        ] as [$name, $slug, $full]) {
            $ids[$slug] = DB::table('roles')->insertGetId([
                'name' => $name, 'slug' => $slug, 'is_full_access' => $full, 'is_system' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('password')->constrained('roles')->nullOnDelete();
        });

        foreach ($ids as $slug => $id) {
            DB::table('employees')->where('role', $slug)->update(['role_id' => $id]);
        }
        DB::table('employees')->whereNull('role_id')->update(['role_id' => $ids['employee']]);

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('role')->default('employee')->after('password');
        });

        foreach (DB::table('roles')->get() as $role) {
            DB::table('employees')->where('role_id', $role->id)->update(['role' => $role->slug]);
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
        });

        Schema::dropIfExists('roles');
    }
};
