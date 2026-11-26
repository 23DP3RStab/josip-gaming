<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Report;
use App\Models\User;
use App\Services\AdminStatsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const ALLOWED_SORT_COLUMNS = ['name', 'email', 'role', 'created_at'];

    private const ALLOWED_SORT_DIRECTIONS = ['asc', 'desc'];

    private const ALLOWED_REPORT_STATUSES = [Report::STATUS_PENDING, Report::STATUS_RESOLVED];

    public function __construct(
        private readonly AdminStatsService $statsService
    ) {}

    public function index(Request $request): Response
    {
        $sortBy = in_array($request->query('sort_by'), self::ALLOWED_SORT_COLUMNS, true)
            ? $request->query('sort_by')
            : 'created_at';

        $sortDir = in_array($request->query('sort_dir'), self::ALLOWED_SORT_DIRECTIONS, true)
            ? $request->query('sort_dir')
            : 'desc';

        $usersQuery = User::query()->withCount(['gameAccounts', 'conversations']);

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
                'is_banned' => $user->isBanned(),
                'banned_until' => $user->banned_until?->toIso8601String(),
                'ban_reason' => $user->ban_reason,
                'game_accounts_count' => $user->game_accounts_count,
                'conversations_count' => $user->conversations_count,
                'created_at' => $user->created_at?->toIso8601String(),
            ]);

        $reportsQuery = Report::query()->with(['reporter:id,name', 'reported:id,name']);
        $reportStatus = $request->query('report_status');

        if (in_array($reportStatus, self::ALLOWED_REPORT_STATUSES, true)) {
            $reportsQuery->where('status', $reportStatus);
        }

        $reports = $reportsQuery->latest()->get();

        $gamesQuery = Game::query()->with('ranks')->orderBy('name');
        if ($gameSearch = trim((string) $request->query('game_search', ''))) {
            $gamesQuery->where('name', 'like', "%{$gameSearch}%");
        }
        $games = $gamesQuery->get();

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
            ],
        ]);
    }
}
