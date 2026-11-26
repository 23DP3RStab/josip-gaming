<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function store(StoreReportRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Report::create([
            'reporter_id' => $request->user()->id,
            'reported_id' => $validated['reported_id'],
            'conversation_id' => $validated['conversation_id'] ?? null,
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
            'status' => Report::STATUS_PENDING,
        ]);

        return back()->with('success', 'Report submitted successfully.');
    }
}
