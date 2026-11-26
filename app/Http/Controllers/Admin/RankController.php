<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRankRequest;
use App\Models\Game;
use App\Models\Rank;
use Illuminate\Http\RedirectResponse;

class RankController extends Controller
{
    public function store(StoreRankRequest $request, Game $game): RedirectResponse
    {
        $validated = $request->validated();
        $weight = $validated['weight'] ?? (($game->ranks()->max('weight') ?? 0) + 1);

        $game->ranks()->create([
            'name' => $validated['name'],
            'weight' => $weight,
        ]);

        return back()->with('success', 'Rank added.');
    }

    public function destroy(Rank $rank): RedirectResponse
    {
        $rank->delete();

        return back()->with('success', 'Rank deleted.');
    }
}
