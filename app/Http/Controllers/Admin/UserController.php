<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustReputationRequest;
use App\Http\Requests\Admin\BanUserRequest;
use App\Http\Requests\Admin\ReportBanRequest;
use App\Models\ModerationAction;
use App\Models\ReputationEvent;
use App\Models\User;
use App\Services\ReputationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private readonly ReputationService $reputationService
    ) {}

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

        $this->reputationService->adjust(
            $user,
            ReputationService::DELTA_TEMP_BAN,
            ReputationEvent::TYPE_PENALTY_TEMP_BAN,
            $request->user(),
            null,
            $validated['reason']
        );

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

    public function adjustReputation(AdjustReputationRequest $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot adjust your own reputation.');
        }

        $validated = $request->validated();

        $event = $this->reputationService->adjust(
            $user,
            (int) $validated['delta'],
            ReputationEvent::TYPE_ADMIN_ADJUSTMENT,
            $request->user(),
            null,
            $validated['reason']
        );

        return back()->with('success', "Updated reputation for {$user->name} to {$event->score_after}.");
    }

    public function reportBan(ReportBanRequest $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id || $user->isAdmin()) {
            return back()->with('error', 'Report restrictions cannot be applied to administrator accounts.');
        }

        $validated = $request->validated();

        $this->reputationService->applyReportBan(
            $user,
            (int) $validated['days'],
            $validated['reason'],
            $request->user()
        );

        return back()->with('success', "Reporting suspended for {$user->name}.");
    }

    public function liftReportBan(Request $request, User $user): RedirectResponse
    {
        $this->reputationService->liftReportBan($user, $request->user());

        return back()->with('success', "Reporting restored for {$user->name}.");
    }
}
