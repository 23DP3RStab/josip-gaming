<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResolveReportRequest;
use App\Models\Message;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService
    ) {}

    public function resolve(ResolveReportRequest $request, Report $report): RedirectResponse
    {
        $this->reportService->resolveReport($report, $request->user(), $request->validated());

        return back()->with('success', "Report #{$report->id} resolved.");
    }

    public function transcript(Report $report): JsonResponse
    {
        $conversation = $report->conversation()->with('users:id,name')->first();

        if (! $conversation) {
            return response()->json([
                'available' => false,
                'conversation' => null,
                'messages' => [],
            ]);
        }

        $messages = $conversation->messages()
            ->with('user:id,name,role')
            ->orderBy('id')
            ->limit(250)
            ->get()
            ->map(fn (Message $m) => [
                'id' => $m->id,
                'user_id' => $m->user_id,
                'user_name' => $m->user?->name ?? 'Unknown',
                'message_text' => $m->message_text,
                'is_system' => (bool) $m->is_system,
                'is_reported' => $report->reported_message_id !== null && $m->id === $report->reported_message_id,
                'created_at' => $m->created_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'available' => true,
            'conversation' => [
                'id' => $conversation->id,
                'type' => $conversation->type,
                'game_name' => $conversation->game_name,
                'status' => $conversation->status,
                'participants' => $conversation->users->pluck('name')->values(),
            ],
            'messages' => $messages,
        ]);
    }
}
