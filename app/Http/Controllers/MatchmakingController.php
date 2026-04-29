<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MatchQueue;
use Illuminate\Support\Facades\Auth;
use App\Models\Conversation;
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
        ]);

        $currentQueueEntry = MatchQueue::updateOrCreate(
            ['user_id' => Auth::id()],
            $validated
        );

        $gameAccount = Auth::user()->gameAccounts()->find($request->game_account_id);

        $match = MatchQueue::where('user_id', '!=', Auth::id())
            ->where('mood', $request->mood)
            ->whereHas('user.gameAccounts', function($query) use ($gameAccount) {
                $query->where('game_name', $gameAccount->game_name);
            })
            ->first();

        if ($match) {
            return $this->createLobby($currentQueueEntry, $match, $gameAccount->game_name);
        }

        return back();
    }

    private function createLobby($user1Queue, $user2Queue, $gameName)
    {
        return DB::transaction(function () use ($user1Queue, $user2Queue, $gameName) {
            $conversation = Conversation::create([
                'type' => 'lobby',
                'game_name' => $gameName,
                'status' => 'active',
                'expires_at' => Carbon::now()->addHours(12)
            ]);

            $conversation->users()->attach([$user1Queue->user_id, $user2Queue->user_id]);

            MatchQueue::whereIn('user_id', [$user1Queue->user_id, $user2Queue->user_id])->delete();

            return back();
        });
    }

    public function leave()
    {
        MatchQueue::where('user_id', Auth::id())->delete();
        return back();
    }
}
