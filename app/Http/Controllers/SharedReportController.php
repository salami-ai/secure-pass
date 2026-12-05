<?php

namespace App\Http\Controllers;

use App\Models\EstateActivityReport;
use App\Services\EstateActivityReportService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SharedReportController extends Controller
{
    public function show(string $token): View
    {
        $report = $this->findShared($token);

        return view('reports.shared', [
            'report' => $report,
            'estate' => $report->estate,
            'visitorPasses' => [],
            'levyPayments' => $report->snapshot['levy_payments'] ?? [],
            'summary' => $report->summary ?? [],
            'visitorDetailsIncluded' => false,
        ]);
    }

    public function pdf(string $token, EstateActivityReportService $reports): Response
    {
        $report = $this->findShared($token);
        $payload = [
            'title' => $report->title,
            'date_from' => $report->date_from,
            'date_to' => $report->date_to,
            'include_visitor_passes' => $report->include_visitor_passes,
            'include_levy_payments' => $report->include_levy_payments,
            'visitor_details_included' => false,
            'summary' => $report->summary ?? [],
            'visitor_passes' => [],
            'levy_payments' => $report->snapshot['levy_payments'] ?? [],
        ];

        $pdf = $reports->toPdf($report->estate, $payload);
        $filename = str($report->estate->slug.'-shared-report')
            ->slug()
            ->append('.pdf')
            ->toString();

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function findShared(string $token): EstateActivityReport
    {
        return EstateActivityReport::query()
            ->with('estate')
            ->where('share_token', $token)
            ->whereNotNull('shared_at')
            ->firstOrFail();
    }
}
