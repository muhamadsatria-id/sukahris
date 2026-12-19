<?php

use App\Http\Controllers\EmployeeTemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])
    ->get('/admin/template-karyawan/{format}', [EmployeeTemplateController::class, 'download'])
    ->whereIn('format', ['xlsx', 'csv'])
    ->name('hris.template.karyawan');
