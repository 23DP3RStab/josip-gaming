<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserStatusController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(User::STATUSES)],
        ]);

        $request->user()->forceFill([
            'status' => $validated['status'],
            'last_seen_at' => now(),
        ])->save();

        return back();
    }
}
