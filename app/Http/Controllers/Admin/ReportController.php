<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function resolve(Report $report): RedirectResponse
    {
        $report->update(['status' => Report::STATUS_RESOLVED]);

        return back()->with('success', 'Report resolved.');
    }
}
