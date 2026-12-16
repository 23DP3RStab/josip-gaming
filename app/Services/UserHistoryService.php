<?php

namespace App\Services;

use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\ReputationEvent;
use App\Models\User;
use App\Models\UserFeedback;

class UserHistoryService
{
    public function __construct(
        private readonly FeedbackService $feedbackService
    ) {}

    /**
     * Build complete moderation summary and chronological timeline for an admin user profile.
     *
     * @return array<string, mixed>
     */
    public function getUserHistory(User $user): array
    {
        $user->loadCount(['gameAccounts', 'conversations', 'warnings']);

        $reportsIssued = $user->reportsFiled()
            ->with(['reported:id,name', 'resolver:id,name', 'conversation:id'])
            ->latest()
            ->get();

        $reportsReceived = $user->reportsReceived()
            ->with(['reporter:id,name', 'resolver:id,name', 'conversation:id'])
            ->latest()
            ->get();

        $moderationActions = $user->moderationActions()
            ->with(['admin:id,name', 'report:id,report_conversation_id'])
            ->latest()
            ->get();

        $issuedValid = $reportsIssued->filter(fn (Report $r) => $r->isUpheld())->count();
        $issuedDismissed = $reportsIssued->where('resolution_action', Report::ACTION_DISMISSED)->count();
        $issuedFake = $reportsIssued->where('resolution_action', Report::ACTION_FAKE_REPORT)->count();
        $issuedPending = $reportsIssued->where('status', Report::STATUS_PENDING)->count();
        $issuedResolvedTotal = $issuedValid + $issuedDismissed + $issuedFake;

        $receivedUpheld = $reportsReceived->filter(fn (Report $r) => $r->isUpheld())->count();
        $receivedDismissed = $reportsReceived->where('resolution_action', Report::ACTION_DISMISSED)->count();
        $receivedFake = $reportsReceived->where('resolution_action', Report::ACTION_FAKE_REPORT)->count();
        $receivedPending = $reportsReceived->where('status', Report::STATUS_PENDING)->count();

        $penaltyActions = $moderationActions->whereIn('action', ModerationAction::PENALTY_ACTIONS);

        $summary = [
            'reports_issued' => [
                'total' => $reportsIssued->count(),
                'valid' => $issuedValid,
                'dismissed' => $issuedDismissed,
                'fake' => $issuedFake,
                'pending' => $issuedPending,
                'accuracy_rate' => $issuedResolvedTotal > 0
                    ? round(($issuedValid / $issuedResolvedTotal) * 100, 1)
                    : null,
            ],
            'reports_received' => [
                'total' => $reportsReceived->count(),
                'upheld' => $receivedUpheld,
                'dismissed' => $receivedDismissed,
                'fake' => $receivedFake,
                'pending' => $receivedPending,
            ],
            'penalties' => [
                'total' => $penaltyActions->count(),
                'warnings' => $penaltyActions->where('action', ModerationAction::ACTION_WARNING)->count(),
                'mutes' => $penaltyActions->where('action', ModerationAction::ACTION_MUTE)->count(),
                'temp_bans' => $penaltyActions->where('action', ModerationAction::ACTION_TEMP_BAN)->count(),
                'perm_bans' => $penaltyActions->where('action', ModerationAction::ACTION_PERM_BAN)->count(),
            ],
        ];

        $timeline = collect();

        foreach ($moderationActions as $act) {
            $timeline->push([
                'key' => "action-{$act->id}",
                'category' => 'penalty',
                'occurred_at' => $act->created_at?->toIso8601String(),
                'action' => $act->action,
                'duration_hours' => $act->duration_hours,
                'duration_days' => $act->duration_days,
                'reason' => $act->reason,
                'admin' => $act->admin?->only(['id', 'name']),
                'report_id' => $act->report_id,
                'report_conversation_id' => $act->report?->report_conversation_id,
            ]);
        }

        foreach ($reportsReceived as $report) {
            $timeline->push([
                'key' => "reported-{$report->id}",
                'category' => 'reported',
                'occurred_at' => $report->created_at?->toIso8601String(),
                'report_id' => $report->id,
                'status' => $report->status,
                'resolution_action' => $report->resolution_action,
                'reason' => $report->reason,
                'details' => $report->details,
                'resolution_note' => $report->resolution_note,
                'resolved_at' => $report->resolved_at?->toIso8601String(),
                'other_user' => $report->reporter?->only(['id', 'name']),
                'resolver' => $report->resolver?->only(['id', 'name']),
                'evidence_snapshot' => $report->evidence_snapshot,
                'has_live_conversation' => $report->conversation_id !== null && $report->conversation !== null,
                'report_conversation_id' => $report->report_conversation_id,
            ]);
        }

        foreach ($reportsIssued as $report) {
            $timeline->push([
                'key' => "issued-{$report->id}",
                'category' => 'report_issued',
                'occurred_at' => $report->created_at?->toIso8601String(),
                'report_id' => $report->id,
                'status' => $report->status,
                'resolution_action' => $report->resolution_action,
                'reason' => $report->reason,
                'details' => $report->details,
                'resolution_note' => $report->resolution_note,
                'resolved_at' => $report->resolved_at?->toIso8601String(),
                'other_user' => $report->reported?->only(['id', 'name']),
                'resolver' => $report->resolver?->only(['id', 'name']),
                'evidence_snapshot' => $report->evidence_snapshot,
                'has_live_conversation' => $report->conversation_id !== null && $report->conversation !== null,
                'report_conversation_id' => $report->report_conversation_id,
            ]);
        }

        $sortedTimeline = $timeline
            ->sortByDesc('occurred_at')
            ->values();

        $reputationEvents = $user->reputationEvents()
            ->with('actor:id,name')
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (ReputationEvent $ev) => [
                'id' => $ev->id,
                'type' => $ev->type,
                'delta' => $ev->delta,
                'score_after' => $ev->score_after,
                'reason' => $ev->reason,
                'report_id' => $ev->report_id,
                'actor' => $ev->actor?->only(['id', 'name']),
                'created_at' => $ev->created_at?->toIso8601String(),
            ])
            ->values();

        $feedbackSummary = $this->feedbackService->getSummaryForUser($user);

        $feedbackReceived = $user->feedbackReceived()
            ->with(['giver:id,name,reputation_score', 'conversation:id,type,game_name'])
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (UserFeedback $fb) => [
                'id' => $fb->id,
                'rating' => $fb->rating,
                'weight' => $fb->weight,
                'tags' => $fb->tags ?? [],
                'comment' => $fb->comment,
                'conversation_id' => $fb->conversation_id,
                'conversation_name' => $fb->conversation?->game_name,
                'other_user' => $fb->giver ? [
                    'id' => $fb->giver->id,
                    'name' => $fb->giver->name,
                    'reputation_score' => (int) ($fb->giver->reputation_score ?? User::REPUTATION_DEFAULT),
                ] : null,
                'created_at' => $fb->created_at?->toIso8601String(),
            ])
            ->values();

        $feedbackGiven = $user->feedbackGiven()
            ->with(['recipient:id,name,reputation_score', 'conversation:id,type,game_name'])
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (UserFeedback $fb) => [
                'id' => $fb->id,
                'rating' => $fb->rating,
                'weight' => $fb->weight,
                'tags' => $fb->tags ?? [],
                'comment' => $fb->comment,
                'conversation_id' => $fb->conversation_id,
                'conversation_name' => $fb->conversation?->game_name,
                'other_user' => $fb->recipient ? [
                    'id' => $fb->recipient->id,
                    'name' => $fb->recipient->name,
                    'reputation_score' => (int) ($fb->recipient->reputation_score ?? User::REPUTATION_DEFAULT),
                ] : null,
                'created_at' => $fb->created_at?->toIso8601String(),
            ])
            ->values();

        return [
            'targetUser' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'reputation_score' => (int) ($user->reputation_score ?? User::REPUTATION_DEFAULT),
                'reputation_tier' => $user->reputationTier(),
                'is_banned' => $user->isBanned(),
                'is_permanently_banned' => (bool) $user->is_permanently_banned,
                'banned_until' => $user->banned_until?->toIso8601String(),
                'ban_reason' => $user->ban_reason,
                'is_muted' => $user->isMuted(),
                'muted_until' => $user->muted_until?->toIso8601String(),
                'mute_reason' => $user->mute_reason,
                'is_report_banned' => $user->isReportBanned(),
                'report_banned_until' => $user->report_banned_until?->toIso8601String(),
                'report_ban_reason' => $user->report_ban_reason,
                'warnings_count' => $user->warnings_count,
                'game_accounts_count' => $user->game_accounts_count,
                'conversations_count' => $user->conversations_count,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'summary' => $summary,
            'timeline' => $sortedTimeline,
            'reputationEvents' => $reputationEvents,
            'feedbackSummary' => $feedbackSummary,
            'feedbackReceived' => $feedbackReceived,
            'feedbackGiven' => $feedbackGiven,
        ];
    }
}
