<?php

namespace App\Console\Commands;

use App\Support\AttendanceGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class MarkAbsent extends Command
{
    protected $signature = 'hris:mark-absent {--date= : Tanggal (Y-m-d), default kemarin}';

    protected $description = 'Menandai karyawan yang tidak absen pada hari kerja sebagai Alpa (atau Izin/Cuti bila disetujui).';

    public function handle(): int
    {
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : today()->subDay();
        $r = AttendanceGenerator::markAbsent($date);
        $this->info($date->format('d/m/Y').": {$r['absent']} alpa, {$r['leave']} izin/cuti.");

        return self::SUCCESS;
    }
}
