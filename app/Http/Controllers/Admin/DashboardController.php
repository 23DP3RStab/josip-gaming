<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Report;
use App\Models\User;
use App\Services\AdminStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const ALLOWED_SORT_COLUMNS = ['name', 'email', 'role', 'reputation_score', 'created_at'];

    private const ALLOWED_SORT_DIRECTIONS = ['asc', 'desc'];

    private const ALLOWED_REPORT_STATUSES = [Report::STATUS_PENDING, Report::STATUS_RESOLVED];

    public function __construct(
        private readonly AdminStatsService $statsService
    ) {}

    public function index(Request $request): Response
    {
        $admin = $request->user();

        $sortBy = in_array($request->query('sort_by'), self::ALLOWED_SORT_COLUMNS, true)
            ? $request->query('sort_by')
            : 'created_at';

        $sortDir = in_array($request->query('sort_dir'), self::ALLOWED_SORT_DIRECTIONS, true)
            ? $request->query('sort_dir')
            : 'desc';

        $usersQuery = User::query()->withCount(['gameAccounts', 'conversations', 'warnings']);

        if ($search = trim((string) $request->query('search', ''))) {
            $usersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $usersQuery
            ->orderBy($sortBy, $sortDir)
            ->paginate(10)
            ->withQueryString()
            ->through(fn (User $user) => [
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
            ]);

        $reportsQuery = Report::query()->with([
            'reporter:id,name,role,reputation_score,report_banned_until',
            'reported' => fn ($q) => $q->withCount(['reportsReceived', 'warnings']),
            'resolver:id,name',
            'conversation:id',
            'reportConversation.messages' => fn ($q) => $q->latest('id')->limit(1),
            'reportConversation.users:id,name',
        ]);

        $reportStatus = $request->query('report_status');

        if (in_array($reportStatus, self::ALLOWED_REPORT_STATUSES, true)) {
            $reportsQuery->where('status', $reportStatus);
        }

        $reports = $reportsQuery->latest()->get()->map(function (Report $report) use ($admin) {
            $conv = $report->reportConversation;
            $hasUnreadChat = false;

            if ($conv && $report->status === Report::STATUS_PENDING) {
                $lastMsg = $conv->messages->first();
                $me = $conv->users->firstWhere('id', $admin->id);
                $lastReadAt = $me?->pivot?->last_read_at;
                $hasUnreadChat = $lastMsg !== null
                    && $lastMsg->user_id !== $admin->id
                    && ($lastReadAt === null || Carbon::parse($lastMsg->created_at)->gt(Carbon::parse($lastReadAt)));
            }

            $reported = $report->reported;

            return [
                'id' => $report->id,
                'reason' => $report->reason,
                'details' => $report->details,
                'status' => $report->status,
                'resolution_action' => $report->resolution_action,
                'resolution_note' => $report->resolution_note,
                'reporter_message' => $report->reporter_message,
                'resolved_at' => $report->resolved_at?->toIso8601String(),
                'created_at' => $report->created_at?->toIso8601String(),
                'reported_message_id' => $report->reported_message_id,
                'evidence_snapshot' => $report->evidence_snapshot,
                'has_live_conversation' => $report->conversation_id !== null && $report->conversation !== null,
                'report_conversation_id' => $report->report_conversation_id,
                'has_unread_chat' => $hasUnreadChat,
                'reporter' => $report->reporter ? [
                    'id' => $report->reporter->id,
                    'name' => $report->reporter->name,
                    'role' => $report->reporter->role,
                    'reputation_score' => (int) ($report->reporter->reputation_score ?? User::REPUTATION_DEFAULT),
                    'reputation_tier' => $report->reporter->reputationTier(),
                    'is_report_banned' => $report->reporter->isReportBanned(),
                ] : null,
                'resolver' => $report->resolver?->only(['id', 'name']),
                'reported' => $reported ? [
                    'id' => $reported->id,
                    'name' => $reported->name,
                    'role' => $reported->role,
                    'reputation_score' => (int) ($reported->reputation_score ?? User::REPUTATION_DEFAULT),
                    'reputation_tier' => $reported->reputationTier(),
                    'is_banned' => $reported->isBanned(),
                    'is_permanently_banned' => (bool) $reported->is_permanently_banned,
                    'is_muted' => $reported->isMuted(),
                    'muted_until' => $reported->muted_until?->toIso8601String(),
                    'warnings_count' => $reported->warnings_count,
                    'reports_received_count' => $reported->reports_received_count,
                ] : null,
            ];
        });

        $gamesQuery = Game::query()->with('ranks')->orderBy('name');
        if ($gameSearch = trim((string) $request->query('game_search', ''))) {
            $gamesQuery->where('name', 'like', "%{$gameSearch}%");
        }
        $games = $gamesQuery->get();

        $highlightReportId = $request->filled('report_id') && is_numeric($request->query('report_id'))
            ? (int) $request->query('report_id')
            : null;

        return Inertia::render('Admin/Dashboard', [
            'stats' => $this->statsService->getDashboardStats(),
            'users' => $users,
            'reports' => $reports,
            'games' => $games,
            'filters' => [
                'search' => (string) $request->query('search', ''),
                'sort_by' => $sortBy,
                'sort_dir' => $sortDir,
                'report_status' => in_array($reportStatus, self::ALLOWED_REPORT_STATUSES, true) ? $reportStatus : '',
                'game_search' => (string) $request->query('game_search', ''),
                'tab' => (string) $request->query('tab', 'stats'),
                'report_id' => $highlightReportId,
            ],
        ]);
    }
}
