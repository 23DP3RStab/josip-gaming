<?php

namespace App\Http\Controllers;

use App\Models\ReputationEvent;
use App\Services\FeedbackService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly FeedbackService $feedbackService
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $recentReputationEvents = $user
            ->reputationEvents()
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (ReputationEvent $ev) => [
                'id' => $ev->id,
                'type' => $ev->type,
                'delta' => $ev->delta,
                'score_after' => $ev->score_after,
                'reason' => $ev->reason,
                'report_id' => $ev->report_id,
                'created_at' => $ev->created_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('Dashboard', [
            'recentReputationEvents' => $recentReputationEvents,
            'feedbackSummary' => $this->feedbackService->getSummaryForUser($user),
        ]);
    }
}
