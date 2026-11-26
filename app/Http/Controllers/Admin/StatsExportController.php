<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminStatsService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatsExportController extends Controller
{
    public function __invoke(AdminStatsService $statsService): StreamedResponse
    {
        return $statsService->streamCsvReport();
    }
}
