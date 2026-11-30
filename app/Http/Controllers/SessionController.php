<?php

namespace App\Http\Controllers;

use App\Services\SessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SessionController extends Controller
{
    public function __construct(
        private readonly SessionService $sessionService
    ) {}

    public function destroy(Request $request, string $session): RedirectResponse
    {
        $currentId = $request->session()->getId();

        if ($session === $currentId) {
            return back()->with('error', 'You cannot revoke your current session here. Use Logout instead.');
        }

        $revoked = $this->sessionService->revokeSession($request->user(), $session, $currentId);

        if (! $revoked) {
            return back()->with('error', 'Session not found or already expired.');
        }

        return back()->with('success', 'Device session signed out.');
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        Auth::logoutOtherDevices($request->string('password')->toString());

        $this->sessionService->revokeOtherSessions(
            $request->user(),
            $request->session()->getId()
        );

        return back()->with('success', 'Signed out of all other devices.');
    }
}
