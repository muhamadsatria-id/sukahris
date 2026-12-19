<?php

namespace App\Support;

use App\Exports\ArrayExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

class TableExporter
{
    /** @param string $format xlsx|csv|pdf */
    public static function download(string $format, string $filename, string $title, array $headings, iterable $rows)
    {
        $rows = collect($rows)->map(fn ($r) => array_values((array) $r))->all();

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('exports.table-pdf', [
                'title' => $title,
                'headings' => $headings,
                'rows' => $rows,
                'printedAt' => now()->translatedFormat('d F Y H:i'),
            ])->setPaper('a4', 'landscape');

            return response()->streamDownload(fn () => print($pdf->output()), $filename.'.pdf');
        }

        $csv = $format === 'csv';

        return Excel::download(
            new ArrayExport($headings, $rows),
            $filename.($csv ? '.csv' : '.xlsx'),
            $csv ? ExcelType::CSV : ExcelType::XLSX,
        );
    }

    public static function formats(): array
    {
        return ['xlsx' => 'Excel (.xlsx)', 'csv' => 'CSV (.csv)', 'pdf' => 'PDF (.pdf)'];
    }

    /** Ambil query tabel yang sedang terfilter jika tersedia, jika tidak pakai query cadangan. */
    public static function tableQuery(object $livewire, $fallback)
    {
        return method_exists($livewire, 'getFilteredSortedTableQuery')
            ? $livewire->getFilteredSortedTableQuery()
            : $fallback;
    }
}
