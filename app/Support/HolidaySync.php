<?php

namespace App\Support;

use App\Models\Holiday;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;

class HolidaySync
{
    /**
     * Tarik hari libur nasional & cuti bersama dari API publik (default: tanggalmerah.upset.dev).
     * type "holiday" => libur nasional, "leave" => cuti bersama.
     *
     * @return int jumlah tanggal yang diproses
     */
    public static function sync(int $year): int
    {
        $base = rtrim((string) SystemSetting::get('holiday_api_url', 'https://tanggalmerah.upset.dev/api'), '/');

        $rows = Http::timeout(20)->acceptJson()
            ->get($base.'/holidays', ['year' => $year])
            ->throw()
            ->json('data', []);

        $count = 0;
        foreach ($rows as $row) {
            if (empty($row['date']) || empty($row['name'])) {
                continue;
            }

            Holiday::query()->updateOrCreate(
                ['date' => $row['date']],
                ['name' => $row['name'], 'is_national_holiday' => ($row['type'] ?? 'holiday') === 'holiday'],
            );
            $count++;
        }

        return $count;
    }
}
