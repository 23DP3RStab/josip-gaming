<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGameRequest;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;

class GameController extends Controller
{
    public function store(StoreGameRequest $request): RedirectResponse
    {
        Game::create($request->validated());

        return back()->with('success', 'Game added.');
    }

    public function destroy(Game $game): RedirectResponse
    {
        $game->delete();

        return back()->with('success', 'Game deleted.');
    }
}
