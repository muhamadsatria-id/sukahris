<?php

namespace App\Http\Controllers;

use App\Exports\EmployeeTemplateSheet;
use App\Exports\EmployeeTemplateWorkbook;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

class EmployeeTemplateController extends Controller
{
    public function download(string $format)
    {
        return $format === 'csv'
            ? Excel::download(new EmployeeTemplateSheet(), 'template-import-karyawan.csv', ExcelType::CSV)
            : Excel::download(new EmployeeTemplateWorkbook(), 'template-import-karyawan.xlsx');
    }
}
