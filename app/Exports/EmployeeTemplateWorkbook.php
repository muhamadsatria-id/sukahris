<?php

namespace App\Exports;

use App\Support\EmployeeImportColumns;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class EmployeeTemplateWorkbook implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [new EmployeeTemplateSheet(), new EmployeeInstructionSheet()];
    }
}
