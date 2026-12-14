<?php

namespace App\Services\Reports;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportExportService
{
    public function __construct(
        private readonly CsvReportExportService $csv,
        private readonly PdfReportExportService $pdf
    ) {}

    public function export(Request $request): Response
    {
        return $request->query('formato') === 'pdf'
            ? $this->pdf->export($request)
            : $this->csv->export($request);
    }
}
