<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BanUserRequest;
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
        $user->ban((int) $validated['days'], $validated['reason']);

        return back()->with('success', "{$user->name} has been banned.");
    }

    public function unban(User $user): RedirectResponse
    {
        $user->unban();

        return back()->with('success', "{$user->name} has been unbanned.");
    }
}
