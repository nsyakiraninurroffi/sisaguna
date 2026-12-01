<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\ExportReportRequest;
use App\Services\ReportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService
    ) {}

    /**
     * Mengekspor laporan donasi dalam format CSV menggunakan streamed response.
     */
    public function export(ExportReportRequest $request): StreamedResponse
    {
        $startDate = $request->validated('start_date');
        $endDate = $request->validated('end_date');
        $filename = 'laporan-food-rescue-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(
            $this->reportService->streamCsv($startDate, $endDate),
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]
        );
    }
}
