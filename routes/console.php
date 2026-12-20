<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('hris:accrue-leave')->dailyAt('00:10');
Schedule::command('hris:mark-absent')->dailyAt('00:30');
Schedule::command('hris:expire-overtime')->dailyAt('00:40');