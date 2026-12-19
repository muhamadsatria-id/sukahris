<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_rules', function (Blueprint $table) {
            $table->id();
            $table->string('target_type');                 // employee | department (morph map)
            $table->unsignedBigInteger('target_id');
            $table->string('module_type')->default('all'); // all | leave | overtime | attendance_correction
            $table->foreignId('approver_id')->constrained('employees')->cascadeOnDelete();
            $table->unsignedTinyInteger('approval_level')->default(1);
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();

            $table->index(['target_type', 'target_id', 'module_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_rules');
    }
};
