<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Game;
use App\Models\Rank;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\GameAccount;
use App\Models\Report;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $stats = [
            'total_users' => User::count(),
            'total_matches' => Conversation::where('type', 'lobby')->count(),
            'total_messages' => Message::count(),
            'game_distribution' => GameAccount::select('game_id', DB::raw('count(*) as total'))
                ->with('game')->groupBy('game_id')->get(),
        ];

        $usersQuery = User::withCount(['gameAccounts', 'conversations']);
        if ($request->search) {
            $usersQuery->where(fn($q) => $q->where('name', 'like', "%{$request->search}%")->orWhere('email', 'like', "%{$request->search}%"));
        }
        $users = $usersQuery->orderBy($request->sort_by ?? 'created_at', $request->sort_dir ?? 'desc')
            ->paginate(10)->withQueryString();

        $reportsQuery = Report::with(['reporter', 'reported']);
        if ($request->report_status) {
            $reportsQuery->where('status', $request->report_status);
        }
        $reports = $reportsQuery->latest()->get();

        $gamesQuery = Game::with('ranks');
        if ($request->game_search) {
            $gamesQuery->where('name', 'like', "%{$request->game_search}%");
        }
        $games = $gamesQuery->get();

        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'users' => $users,
            'reports' => $reports,
            'games' => $games,
            'filters' => $request->only(['search', 'sort_by', 'sort_dir', 'report_status', 'game_search', 'tab'])
        ]);
    }

    public function storeGame(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:games,name|max:255',
            'max_party_size' => 'required|integer|min:1|max:100',
        ]);
        Game::create($validated);
        return back();
    }

    public function destroyGame(Game $game)
    {
        $game->delete();
        return back();
    }

    public function storeRank(Request $request, Game $game)
    {
        $validated = $request->validate(['name' => 'required|string|max:255']);
        $game->ranks()->create(['name' => $validated['name'], 'weight' => 0]);
        return back();
    }

    public function destroyRank(Rank $rank)
    {
        $rank->delete();
        return back();
    }

    public function resolveReport(Report $report)
    {
        $report->update(['status' => 'resolved']);
        return back();
    }

    public function toggleUserRole(User $user)
    {
        $user->update(['role' => $user->role === 'admin' ? 'user' : 'admin']);
        return back();
    }

    public function banUser(Request $request, User $user)
    {
        $user->update([
            'banned_until' => now()->addDays($request->days ?? 7),
            'ban_reason' => $request->reason
        ]);
        return back();
    }

    public function unbanUser(User $user)
    {
        $user->update(['banned_until' => null, 'ban_reason' => null]);
        return back();
    }

    public function exportStats()
    {
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=system_report_" . date('Y-m-d') . ".csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['SYSTEM TOTALS']);
            fputcsv($file, ['Total Users', User::count()]);
            fputcsv($file, ['Total Lobbies', Conversation::where('type', 'lobby')->count()]);
            fputcsv($file, ['Total Group Chats', Conversation::where('type', 'group')->count()]);
            fputcsv($file, ['Total Messages', Message::count()]);
            fputcsv($file, ['Total Reports', Report::count()]);
            fputcsv($file, []);

            fputcsv($file, ['GAME POPULARITY']);
            fputcsv($file, ['Game', 'Active Profiles']);
            $distribution = GameAccount::select('game_id', DB::raw('count(*) as total'))
                ->with('game')->groupBy('game_id')->get();
            foreach($distribution as $item) {
                fputcsv($file, [$item->game->name, $item->total]);
            }
            fputcsv($file, []);

            fputcsv($file, ['USER SUMMARY']);
            fputcsv($file, ['ID', 'Name', 'Email', 'Role', 'Status', 'Joined At']);
            User::all()->each(function($u) use ($file) {
                fputcsv($file, [
                    $u->id, $u->name, $u->email, $u->role,
                    $u->banned_until && now()->lt($u->banned_until) ? 'Banned' : 'Active',
                    $u->created_at->toDateString()
                ]);
            });

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }
}
