<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\LeaveAccrual;
use App\Models\LeaveType;
use App\Models\SystemSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pemberian jatah cuti tahunan otomatis.
 *  - disabled: tidak ada proses otomatis (kuota diatur manual)
 *  - yearly  : jatah penuh diberikan sekali tiap awal tahun
 *  - monthly : jatah/12 ditambahkan tiap bulan
 * Aman dijalankan berulang: periode yang sudah diproses dilewati (tabel leave_accruals).
 */
class LeaveAccrualService
{
    /** @return array{mode:string, granted:int, skipped:int, message:string} */
    public static function run(?Carbon $today = null): array
    {
        $today = ($today ?? today())->copy()->startOfDay();
        $mode = (string) SystemSetting::get('annual_leave_mode', 'disabled');

        if (! in_array($mode, ['yearly', 'monthly'], true)) {
            return ['mode' => $mode, 'granted' => 0, 'skipped' => 0, 'message' => 'Pemberian jatah cuti otomatis sedang nonaktif.'];
        }

        $days = (float) SystemSetting::get('annual_leave_days', 12);
        $carry = SystemSetting::bool('annual_leave_carry_over', false);
        $carryMax = (float) SystemSetting::get('annual_leave_carry_max', 5);
        $minMonths = (int) (LeaveType::query()->where('code', 'CT')->value('min_service_months') ?? 12);

        $key = $mode === 'yearly' ? (string) $today->year : $today->format('Y-m');
        $amount = $mode === 'yearly' ? $days : round($days / 12, 1);
        $newYear = $today->month === 1;
        $granted = 0;
        $skipped = 0;

        Employee::query()->where('is_active', true)->whereNotNull('join_date')
            ->chunkById(200, function ($employees) use (&$granted, &$skipped, $today, $minMonths, $key, $amount, $mode, $newYear, $carry, $carryMax) {
                foreach ($employees as $e) {
                    $eligible = $e->join_date->copy()->addMonths($minMonths)->lte($today);
                    $done = LeaveAccrual::query()->where('employee_id', $e->getKey())->where('period_key', $key)->exists();

                    if (! $eligible || $done) {
                        $skipped++;

                        continue;
                    }

                    DB::transaction(function () use ($e, $key, $amount, $mode, $newYear, $carry, $carryMax) {
                        $balance = (float) $e->annual_leave_quota;
                        $note = null;

                        if ($newYear) {
                            $balance = $carry ? min($balance, $carryMax) : 0.0;
                            $note = $carry ? "Sisa dibawa maks. {$carryMax} hari" : 'Sisa tahun lalu direset';
                        }

                        if ($mode === 'yearly' && ! $newYear) {
                            // diaktifkan di tengah tahun: catat baseline saja agar saldo yang ada tidak berlipat
                            $granted = 0.0;
                            $note = 'Saldo awal (diaktifkan di tengah tahun)';
                        } else {
                            $granted = $amount;
                            $balance += $amount;
                        }

                        LeaveAccrual::query()->create([
                            'employee_id' => $e->getKey(), 'period_key' => $key,
                            'days' => $granted, 'balance_after' => $balance, 'note' => $note,
                        ]);

                        $e->forceFill(['annual_leave_quota' => $balance])->save();
                    });

                    $granted++;
                }
            });

        ActivityLogger::log('accrual', "Pemberian jatah cuti ({$mode}, periode {$key}): {$granted} karyawan", null, ['skipped' => $skipped], 'Izin & Cuti');

        return [
            'mode' => $mode, 'granted' => $granted, 'skipped' => $skipped,
            'message' => "Jatah cuti diproses untuk {$granted} karyawan (dilewati {$skipped}: belum memenuhi masa kerja, tanpa tanggal masuk, atau periode sudah diproses).",
        ];
    }
}
