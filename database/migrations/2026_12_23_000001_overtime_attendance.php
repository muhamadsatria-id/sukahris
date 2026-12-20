<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('overtimes', function (Blueprint $table) {
            $table->time('start_time')->nullable()->change();
            $table->time('end_time')->nullable()->change();

            $table->string('source')->default('manual')->after('employee_id'); // attendance | manual | request
            $table->dateTime('start_at')->nullable()->after('end_time');
            $table->dateTime('end_at')->nullable()->after('start_at');
            $table->decimal('start_latitude', 10, 7)->nullable()->after('end_at');
            $table->decimal('start_longitude', 10, 7)->nullable()->after('start_latitude');
            $table->string('start_photo')->nullable()->after('start_longitude');
            $table->decimal('end_latitude', 10, 7)->nullable()->after('start_photo');
            $table->decimal('end_longitude', 10, 7)->nullable()->after('end_latitude');
            $table->string('end_photo')->nullable()->after('end_longitude');
            $table->boolean('is_mock_location')->default(false)->after('end_photo');
            $table->dateTime('expires_at')->nullable()->after('status'); // batas persetujuan susulan

            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::table('overtimes', function (Blueprint $table) {
            $table->dropIndex(['status', 'expires_at']);
            $table->dropColumn([
                'source', 'start_at', 'end_at', 'start_latitude', 'start_longitude', 'start_photo',
                'end_latitude', 'end_longitude', 'end_photo', 'is_mock_location', 'expires_at',
            ]);
        });
    }
};
