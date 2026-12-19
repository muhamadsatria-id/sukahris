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
            $table->foreignId('employment_status_id')
                ->nullable()
                ->after('employment_status')
                ->constrained('employee_statuses')
                ->nullOnDelete();

            $table->foreignId('bank_id')
                ->nullable()
                ->after('bank_name')
                ->constrained('banks')
                ->nullOnDelete();

            $table->boolean('whatsapp_same_as_phone')->default(false)->after('phone');
            $table->string('whatsapp_number')->nullable()->after('whatsapp_same_as_phone');
        });

        $this->seedDefaultEmploymentStatuses();
        $this->backfillEmploymentStatuses();
        $this->backfillBanks();
        $this->backfillWhatsapp();

        Schema::table('employees', function (Blueprint $table) {
            $table->string('nip')->nullable()->change();
            $table->string('salary_type')->nullable()->default(null)->change();
            $table->decimal('salary_amount', 15, 2)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('nip')->nullable(false)->change();
            $table->string('salary_type')->nullable(false)->default('monthly')->change();
            $table->decimal('salary_amount', 15, 2)->nullable(false)->default(0)->change();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employment_status_id');
            $table->dropConstrainedForeignId('bank_id');
            $table->dropColumn(['whatsapp_same_as_phone', 'whatsapp_number']);
        });
    }

    private function seedDefaultEmploymentStatuses(): void
    {
        $now = now();

        $statuses = [
            ['name' => 'Tetap', 'is_active' => true, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kontrak', 'is_active' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Probation', 'is_active' => true, 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Harian Lepas', 'is_active' => true, 'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Magang', 'is_active' => true, 'sort_order' => 5, 'created_at' => $now, 'updated_at' => $now],
        ];

        foreach ($statuses as $status) {
            DB::table('employee_statuses')->updateOrInsert(
                ['name' => $status['name']],
                $status,
            );
        }
    }

    private function backfillEmploymentStatuses(): void
    {
        $map = [
            'permanent' => 'Tetap',
            'contract' => 'Kontrak',
            'probation' => 'Probation',
            'daily' => 'Harian Lepas',
            'intern' => 'Magang',
        ];

        foreach ($map as $enumValue => $name) {
            $statusId = DB::table('employee_statuses')->where('name', $name)->value('id');

            if (! $statusId) {
                continue;
            }

            DB::table('employees')
                ->where('employment_status', $enumValue)
                ->whereNull('employment_status_id')
                ->update(['employment_status_id' => $statusId]);
        }
    }

    private function backfillBanks(): void
    {
        $names = DB::table('employees')
            ->whereNotNull('bank_name')
            ->where('bank_name', '!=', '')
            ->distinct()
            ->pluck('bank_name');

        $now = now();

        foreach ($names as $name) {
            $trimmed = trim((string) $name);

            if ($trimmed === '') {
                continue;
            }

            DB::table('banks')->updateOrInsert(
                ['name' => $trimmed],
                ['name' => $trimmed, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            );

            $bankId = DB::table('banks')->where('name', $trimmed)->value('id');

            DB::table('employees')
                ->where('bank_name', $name)
                ->whereNull('bank_id')
                ->update(['bank_id' => $bankId]);
        }
    }

    private function backfillWhatsapp(): void
    {
        DB::table('employees')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->update([
                'whatsapp_same_as_phone' => true,
                'whatsapp_number' => DB::raw('phone'),
            ]);
    }
};
