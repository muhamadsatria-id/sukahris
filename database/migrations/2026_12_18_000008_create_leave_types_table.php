<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('deduct_annual_quota')->default(false);
            $table->boolean('is_paid')->default(true);
            $table->boolean('require_attachment')->default(false);
            $table->unsignedSmallInteger('max_days_per_request')->nullable();
            $table->unsignedSmallInteger('min_days_before_annual_leave')->nullable(); // H-N, misal 3
            $table->unsignedSmallInteger('max_days_after_sick_leave')->nullable();    // H+N, misal 2
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_types');
    }
};
