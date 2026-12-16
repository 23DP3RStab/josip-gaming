<?php

namespace App\Services;

use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\ReputationEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReputationService
{
    public const DELTA_REPORT_UPHELD = 3;

    public const DELTA_FAKE_REPORT = -8;

    public const DELTA_WARNING = -8;

    public const DELTA_MUTE = -15;

    public const DELTA_TEMP_BAN = -25;

    public const AUTO_REPORT_BAN_WINDOW_DAYS = 30;

    public const AUTO_REPORT_BAN_LEVEL_1_COUNT = 2;

    public const AUTO_REPORT_BAN_LEVEL_1_DAYS = 7;

    public const AUTO_REPORT_BAN_LEVEL_2_COUNT = 3;

    public const AUTO_REPORT_BAN_LEVEL_2_DAYS = 30;

    /**
     * Adjust a user's reputation score within [0, 100] and record an immutable audit event.
     */
    public function adjust(
        User $user,
        int $delta,
        string $type,
        ?User $actor = null,
        ?Report $report = null,
        ?string $reason = null
    ): ReputationEvent {
        return DB::transaction(function () use ($user, $delta, $type, $actor, $report, $reason): ReputationEvent {
            $fresh = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $before = (int) ($fresh->reputation_score ?? User::REPUTATION_DEFAULT);
            $after = max(User::REPUTATION_MIN, min(User::REPUTATION_MAX, $before + $delta));
            $appliedDelta = $after - $before;

            $fresh->forceFill(['reputation_score' => $after])->save();
            $user->reputation_score = $after;

            return ReputationEvent::create([
                'user_id' => $fresh->id,
                'actor_id' => $actor?->id,
                'report_id' => $report?->id,
                'type' => $type,
                'delta' => $appliedDelta,
                'score_after' => $after,
                'reason' => $reason !== null ? mb_substr(trim($reason), 0, 255) : null,
            ]);
        });
    }

    /**
     * Drop a user's reputation score straight to 0 (used for permanent bans).
     */
    public function dropToZero(
        User $user,
        string $type,
        ?User $actor = null,
        ?Report $report = null,
        ?string $reason = null
    ): ReputationEvent {
        $current = (int) ($user->reputation_score ?? User::REPUTATION_DEFAULT);

        return $this->adjust($user, -$current, $type, $actor, $report, $reason);
    }

    /**
     * Automatically impose a temporary report-ban when a user accumulates repeat fake reports
     * within the rolling 30-day window.
     */
    public function applyAutoReportBanIfNeeded(User $reporter, ?User $admin = null, ?Report $report = null): ?int
    {
        if ($reporter->isAdmin()) {
            return null;
        }

        $recentFakeCount = Report::query()
            ->where('reporter_id', $reporter->id)
            ->where('resolution_action', Report::ACTION_FAKE_REPORT)
            ->where('resolved_at', '>=', now()->subDays(self::AUTO_REPORT_BAN_WINDOW_DAYS))
            ->count();

        $days = null;
        if ($recentFakeCount >= self::AUTO_REPORT_BAN_LEVEL_2_COUNT) {
            $days = self::AUTO_REPORT_BAN_LEVEL_2_DAYS;
        } elseif ($recentFakeCount >= self::AUTO_REPORT_BAN_LEVEL_1_COUNT) {
            $days = self::AUTO_REPORT_BAN_LEVEL_1_DAYS;
        }

        if ($days === null) {
            return null;
        }

        $proposedUntil = now()->addDays($days);
        if ($reporter->report_banned_until !== null && $reporter->report_banned_until->gte($proposedUntil)) {
            return null;
        }

        $reason = "Automated report restriction ({$recentFakeCount} false reports in ".self::AUTO_REPORT_BAN_WINDOW_DAYS.' days).';

        $this->applyReportBan($reporter, $days, $reason, $admin, $report);

        return $days;
    }

    public function applyReportBan(
        User $user,
        int $days,
        string $reason,
        ?User $admin = null,
        ?Report $report = null
    ): void {
        if ($user->isAdmin()) {
            return;
        }

        $user->reportBan($days, $reason);

        ModerationAction::create([
            'user_id' => $user->id,
            'admin_id' => $admin?->id,
            'report_id' => $report?->id,
            'action' => ModerationAction::ACTION_REPORT_BAN,
            'duration_days' => $days,
            'reason' => $reason,
        ]);
    }

    public function liftReportBan(User $user, User $admin): void
    {
        $user->unbanReports();

        ModerationAction::create([
            'user_id' => $user->id,
            'admin_id' => $admin->id,
            'action' => ModerationAction::ACTION_REPORT_UNBAN,
        ]);
    }
}
