<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BanUserRequest;
use App\Models\ModerationAction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function toggleRole(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot change your own role.');
        }

        $user->toggleRole();

        return back()->with('success', "Updated role for {$user->name}.");
    }

    public function ban(BanUserRequest $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot ban yourself.');
        }

        $validated = $request->validated();
        $days = (int) $validated['days'];
        $user->ban($days, $validated['reason']);

        ModerationAction::create([
            'user_id' => $user->id,
            'admin_id' => $request->user()->id,
            'action' => ModerationAction::ACTION_TEMP_BAN,
            'duration_days' => $days,
            'reason' => $validated['reason'],
        ]);

        return back()->with('success', "{$user->name} has been banned.");
    }

    public function unban(Request $request, User $user): RedirectResponse
    {
        $user->unban();

        ModerationAction::create([
            'user_id' => $user->id,
            'admin_id' => $request->user()->id,
            'action' => ModerationAction::ACTION_UNBAN,
        ]);

        return back()->with('success', "{$user->name} has been unbanned.");
    }

    public function unmute(Request $request, User $user): RedirectResponse
    {
        $user->unmute();

        ModerationAction::create([
            'user_id' => $user->id,
            'admin_id' => $request->user()->id,
            'action' => ModerationAction::ACTION_UNMUTE,
        ]);

        return back()->with('success', "{$user->name} has been unmuted.");
    }
}
