<?php

namespace App\Exports;

use App\Support\EmployeeImportColumns;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class EmployeeInstructionSheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
{
    public function array(): array
    {
        return array_map(fn ($c) => [$c[0], $c[2] ? 'Wajib' : 'Opsional', $c[3]], EmployeeImportColumns::all());
    }

    public function headings(): array
    {
        return ['Kolom', 'Wajib / Opsional', 'Keterangan'];
    }

    public function title(): string
    {
        return 'Petunjuk';
    }
}
