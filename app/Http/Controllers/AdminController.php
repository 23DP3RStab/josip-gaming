<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Game;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\GameAccount;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'total_matches' => Conversation::where('type', 'lobby')->count(),
            'total_messages' => Message::count(),

            'game_distribution' => GameAccount::select('game_id', DB::raw('count(*) as total'))
                ->with('game')
                ->groupBy('game_id')
                ->get(),

            'mood_stats' => DB::table('match_queues')
                ->select('mood', DB::raw('count(*) as count'))
                ->groupBy('mood')
                ->get()
        ];

        $users = User::withCount(['gameAccounts', 'conversations'])
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'users' => $users
        ]);
    }

    public function toggleUserRole(User $user)
    {
        $newRole = $user->role === 'admin' ? 'user' : 'admin';
        $user->update(['role' => $newRole]);
        return back();
    }
}
