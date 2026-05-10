<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MatchQueue;
use App\Models\GameAccount;
use App\Models\Conversation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MatchmakingController extends Controller
{
    public function join(Request $request)
    {
        $validated = $request->validate([
            'game_account_id' => 'required|exists:game_accounts,id',
            'mood' => 'required|string',
            'mic_required' => 'required|boolean',
            'language' => 'required|string',
            'lobby_size' => 'required|integer|in:2,3,5',
        ]);

        $account = GameAccount::findOrFail($request->game_account_id);

        $currentQueueEntry = MatchQueue::updateOrCreate(
            ['user_id' => Auth::id()],
            array_merge($validated, [
                'game_id' => $account->game_id,
                'rank_id' => $account->rank_id,
            ])
        );

        $potentialMatches = MatchQueue::where('game_id', $account->game_id)
            ->where('rank_id', $account->rank_id)
            ->where('mood', $request->mood)
            ->where('language', $request->language)
            ->where('lobby_size', $request->lobby_size)
            ->where('mic_required', $request->mic_required)
            ->limit($request->lobby_size)
            ->get();

        if ($potentialMatches->count() >= $request->lobby_size) {
            return $this->createLobby($potentialMatches, $account->game->name);
        }

        return back();
    }

    private function createLobby($players, $gameName)
    {
        return DB::transaction(function () use ($players, $gameName) {
            $conversation = Conversation::create([
                'type' => 'lobby',
                'game_name' => $gameName,
                'status' => 'active',
                'expires_at' => Carbon::now()->addHours(12)
            ]);

            $userIds = $players->pluck('user_id')->toArray();
            $conversation->users()->attach($userIds);

            MatchQueue::whereIn('user_id', $userIds)->delete();

            return back();
        });
    }

    public function leave()
    {
        MatchQueue::where('user_id', Auth::id())->delete();
        return back();
    }
}
