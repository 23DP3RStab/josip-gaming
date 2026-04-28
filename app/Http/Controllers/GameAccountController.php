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
            'game_name' => 'required|string|max:255',
            'in_game_name' => 'required|string|max:255',
            'rank' => 'required|string|max:255',
        ]);

        Auth::user()->gameAccounts()->create($validated);

        return back()->with('message', 'Game account added successfully!');
    }
}
