<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGameAccountRequest;
use App\Http\Requests\UpdateGameAccountRequest;
use App\Models\GameAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class GameAccountController extends Controller
{
    public function store(StoreGameAccountRequest $request): RedirectResponse
    {
        $request->user()->gameAccounts()->create($request->validated());

        return back()->with('success', 'Game account added.');
    }

    public function update(UpdateGameAccountRequest $request, GameAccount $gameAccount): RedirectResponse
    {
        $gameAccount->update($request->validated());

        return back()->with('success', 'Game account updated.');
    }

    public function destroy(GameAccount $gameAccount): RedirectResponse
    {
        Gate::authorize('delete', $gameAccount);

        $gameAccount->delete();

        return back()->with('success', 'Game account removed.');
    }
}
