<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService
    ) {}

    public function store(StoreReportRequest $request): RedirectResponse
    {
        $report = $this->reportService->createReportWithChat(
            $request->user(),
            $request->validated()
        );

        return back()->with('success', "Report #{$report->id} submitted. A support chat has been opened.");
    }
}
