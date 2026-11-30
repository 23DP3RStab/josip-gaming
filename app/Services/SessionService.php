<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SessionService
{
    private function tableName(): string
    {
        return (string) config('session.table', 'sessions');
    }

    private function cutoffTimestamp(): int
    {
        $lifetimeMinutes = max(1, (int) config('session.lifetime', 120));

        return now()->subMinutes($lifetimeMinutes)->getTimestamp();
    }

    /**
     * Count active (unexpired) sessions for the given user.
     */
    public function countActiveSessions(User $user): int
    {
        if (config('session.driver') !== 'database') {
            return 1;
        }

        $count = DB::connection(config('session.connection'))
            ->table($this->tableName())
            ->where('user_id', $user->id)
            ->where('last_activity', '>=', $this->cutoffTimestamp())
            ->count();

        return max(1, $count);
    }

    /**
     * Return active sessions for a user, formatted for the Settings UI.
     *
     * @return list<array{
     *     id: string,
     *     ip_address: string,
     *     browser: string,
     *     platform: string,
     *     device_type: string,
     *     is_current: bool,
     *     last_active_at: string,
     *     last_active_human: string
     * }>
     */
    public function getUserSessions(User $user, Request $request): array
    {
        $currentId = $request->session()->getId();

        if (config('session.driver') !== 'database') {
            return [$this->buildCurrentFallbackSession($currentId, $request)];
        }

        $rows = DB::connection(config('session.connection'))
            ->table($this->tableName())
            ->where('user_id', $user->id)
            ->where('last_activity', '>=', $this->cutoffTimestamp())
            ->orderByDesc('last_activity')
            ->get();

        $sessions = $rows->map(function (object $row) use ($currentId): array {
            $parsed = $this->parseUserAgent((string) ($row->user_agent ?? ''));
            $lastActive = Carbon::createFromTimestamp((int) $row->last_activity);

            return [
                'id' => (string) $row->id,
                'ip_address' => (string) ($row->ip_address ?: 'Unknown'),
                'browser' => $parsed['browser'],
                'platform' => $parsed['platform'],
                'device_type' => $parsed['device_type'],
                'is_current' => (string) $row->id === $currentId,
                'last_active_at' => $lastActive->toIso8601String(),
                'last_active_human' => $lastActive->diffForHumans(),
            ];
        })->values()->all();

        $hasCurrent = collect($sessions)->contains('is_current', true);
        if (! $hasCurrent && $currentId !== '') {
            array_unshift($sessions, $this->buildCurrentFallbackSession($currentId, $request));
        }

        // Always float current device to top while keeping others ordered by last_activity
        usort($sessions, static function (array $a, array $b): int {
            if ($a['is_current'] !== $b['is_current']) {
                return $a['is_current'] ? -1 : 1;
            }

            return strcmp($b['last_active_at'], $a['last_active_at']);
        });

        return $sessions;
    }

    /**
     * Revoke one specific other session for the user.
     */
    public function revokeSession(User $user, string $sessionId, string $currentSessionId): bool
    {
        if ($sessionId === $currentSessionId) {
            return false;
        }

        if (config('session.driver') !== 'database') {
            return false;
        }

        $deleted = DB::connection(config('session.connection'))
            ->table($this->tableName())
            ->where('user_id', $user->id)
            ->where('id', $sessionId)
            ->delete();

        return $deleted > 0;
    }

    /**
     * Purge all database sessions for the user except the current one.
     */
    public function revokeOtherSessions(User $user, string $currentSessionId): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::connection(config('session.connection'))
            ->table($this->tableName())
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }

    /**
     * @return array{browser: string, platform: string, device_type: string}
     */
    public function parseUserAgent(string $ua): array
    {
        $platform = 'Unknown OS';
        $deviceType = 'desktop';

        if (preg_match('/iPad/i', $ua)) {
            $platform = 'iPadOS';
            $deviceType = 'tablet';
        } elseif (preg_match('/iPhone|iPod/i', $ua)) {
            $platform = 'iOS';
            $deviceType = 'mobile';
        } elseif (preg_match('/Android/i', $ua)) {
            $platform = 'Android';
            $deviceType = preg_match('/Mobile/i', $ua) ? 'mobile' : 'tablet';
        } elseif (preg_match('/CrOS/i', $ua)) {
            $platform = 'ChromeOS';
        } elseif (preg_match('/Windows NT|Win64|WOW64/i', $ua)) {
            $platform = 'Windows';
        } elseif (preg_match('/Macintosh|Mac OS X/i', $ua)) {
            $platform = 'macOS';
        } elseif (preg_match('/Linux/i', $ua)) {
            $platform = 'Linux';
        }

        $browser = 'Unknown Browser';
        if (preg_match('/Edg(?:A|iOS)?\//i', $ua)) {
            $browser = 'Edge';
        } elseif (preg_match('/OPR\/|Opera/i', $ua)) {
            $browser = 'Opera';
        } elseif (preg_match('/Firefox\/|FxiOS\//i', $ua)) {
            $browser = 'Firefox';
        } elseif (preg_match('/Chrome\/|CriOS\//i', $ua)) {
            $browser = 'Chrome';
        } elseif (preg_match('/Safari\//i', $ua)) {
            $browser = 'Safari';
        }

        return [
            'browser' => $browser,
            'platform' => $platform,
            'device_type' => $deviceType,
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     ip_address: string,
     *     browser: string,
     *     platform: string,
     *     device_type: string,
     *     is_current: bool,
     *     last_active_at: string,
     *     last_active_human: string
     * }
     */
    private function buildCurrentFallbackSession(string $currentId, Request $request): array
    {
        $parsed = $this->parseUserAgent((string) $request->userAgent());
        $now = now();

        return [
            'id' => $currentId ?: 'current',
            'ip_address' => (string) ($request->ip() ?: '127.0.0.1'),
            'browser' => $parsed['browser'],
            'platform' => $parsed['platform'],
            'device_type' => $parsed['device_type'],
            'is_current' => true,
            'last_active_at' => $now->toIso8601String(),
            'last_active_human' => $now->diffForHumans(),
        ];
    }
}
