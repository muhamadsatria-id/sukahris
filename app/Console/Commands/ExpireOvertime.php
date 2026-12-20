<?php

namespace App\Console\Commands;

use App\Support\OvertimeService;
use Illuminate\Console\Command;

class ExpireOvertime extends Command
{
    protected $signature = 'hris:expire-overtime';

    protected $description = 'Menandai pengajuan lembur yang melewati batas persetujuan sebagai Kedaluwarsa.';

    public function handle(): int
    {
        $this->info(OvertimeService::expireDue().' pengajuan lembur ditandai kedaluwarsa.');

        return self::SUCCESS;
    }
}
