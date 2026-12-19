<?php

namespace App\Console\Commands;

use App\Support\LeaveAccrualService;
use Illuminate\Console\Command;

class AccrueLeave extends Command
{
    protected $signature = 'hris:accrue-leave';

    protected $description = 'Memberikan jatah cuti tahunan otomatis sesuai pengaturan (per tahun / per bulan).';

    public function handle(): int
    {
        $this->info(LeaveAccrualService::run()['message']);

        return self::SUCCESS;
    }
}
