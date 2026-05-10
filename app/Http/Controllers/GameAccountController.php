<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GameAccount;
use Illuminate\Support\Facades\Auth;

class GameAccountController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'game_id' => 'required|exists:games,id',
            'rank_id' => 'required|exists:ranks,id',
            'in_game_name' => 'required|string|max:255',
        ]);

        Auth::user()->gameAccounts()->create($validated);
        return back();
    }

    public function update(Request $request, GameAccount $gameAccount)
    {
        if ($gameAccount->user_id !== Auth::id()) abort(403);

        $validated = $request->validate([
            'rank_id' => 'required|exists:ranks,id',
            'in_game_name' => 'required|string|max:255',
        ]);

        $gameAccount->update($validated);
        return back();
    }

    public function destroy(GameAccount $gameAccount)
    {
        if ($gameAccount->user_id !== Auth::id()) abort(403);
        $gameAccount->delete();
        return back();
    }
}
