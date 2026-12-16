<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_USER = 'user';

    public const ROLE_ADMIN = 'admin';

    public const STATUS_ONLINE = 'online';

    public const STATUS_DND = 'dnd';

    public const STATUS_OFFLINE = 'offline';

    public const STATUSES = [
        self::STATUS_ONLINE,
        self::STATUS_DND,
        self::STATUS_OFFLINE,
    ];

    public const PRESENCE_TIMEOUT_MINUTES = 2;

    public const REPUTATION_MIN = 0;

    public const REPUTATION_MAX = 100;

    public const REPUTATION_DEFAULT = 50;

    public const TIER_LOW_TRUST = 'low_trust';

    public const TIER_CAUTIOUS = 'cautious';

    public const TIER_GOOD = 'good';

    public const TIER_TRUSTED = 'trusted';

    public const TIER_LOW_TRUST_MAX = 24;

    public const TIER_CAUTIOUS_MAX = 49;

    public const TIER_GOOD_MAX = 74;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'last_seen_at',
        'reputation_score',
        'banned_until',
        'ban_reason',
        'is_permanently_banned',
        'muted_until',
        'mute_reason',
        'report_banned_until',
        'report_ban_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_seen_at' => 'datetime',
            'reputation_score' => 'integer',
            'banned_until' => 'datetime',
            'is_permanently_banned' => 'boolean',
            'muted_until' => 'datetime',
            'report_banned_until' => 'datetime',
        ];
    }

    public function reputationTier(): string
    {
        $score = (int) ($this->reputation_score ?? self::REPUTATION_DEFAULT);

        if ($score <= self::TIER_LOW_TRUST_MAX) {
            return self::TIER_LOW_TRUST;
        }

        if ($score <= self::TIER_CAUTIOUS_MAX) {
            return self::TIER_CAUTIOUS;
        }

        if ($score <= self::TIER_GOOD_MAX) {
            return self::TIER_GOOD;
        }

        return self::TIER_TRUSTED;
    }

    public function isLowTrust(): bool
    {
        return $this->reputationTier() === self::TIER_LOW_TRUST;
    }

    public function isTrusted(): bool
    {
        return $this->reputationTier() === self::TIER_TRUSTED;
    }

    /**
     * Unsigned magnitude of reputation impact when this user rates another player.
     * Low Trust users cannot submit negative feedback (weight 0).
     */
    public function feedbackWeight(int $rating): int
    {
        return match ($this->reputationTier()) {
            self::TIER_TRUSTED => 3,
            self::TIER_GOOD => 2,
            self::TIER_CAUTIOUS => 1,
            default => $rating > 0 ? 1 : 0,
        };
    }

    public function isReportBanned(): bool
    {
        return $this->report_banned_until !== null && $this->report_banned_until->isFuture();
    }

    public function reportBan(int $days, string $reason): void
    {
        $this->update([
            'report_banned_until' => now()->addDays($days),
            'report_ban_reason' => $reason,
        ]);
    }

    public function unbanReports(): void
    {
        $this->update([
            'report_banned_until' => null,
            'report_ban_reason' => null,
        ]);
    }

    public function effectiveStatus(): string
    {
        $preference = $this->status ?: self::STATUS_ONLINE;

        if ($preference === self::STATUS_OFFLINE) {
            return self::STATUS_OFFLINE;
        }

        if ($this->last_seen_at === null || $this->last_seen_at->lt(now()->subMinutes(self::PRESENCE_TIMEOUT_MINUTES))) {
            return self::STATUS_OFFLINE;
        }

        return in_array($preference, self::STATUSES, true)
            ? $preference
            : self::STATUS_ONLINE;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isBanned(): bool
    {
        return (bool) $this->is_permanently_banned
            || ($this->banned_until !== null && $this->banned_until->isFuture());
    }

    public function formatBanMessage(): string
    {
        $reason = $this->ban_reason ?: 'Violation of community guidelines.';

        if ($this->is_permanently_banned) {
            return "Your account has been permanently banned. Reason: {$reason}";
        }

        $until = $this->banned_until?->format('Y-m-d H:i') ?? 'unknown';

        return "Your account is banned until {$until}. Reason: {$reason}";
    }

    public function ban(int $days, string $reason): void
    {
        $this->update([
            'banned_until' => now()->addDays($days),
            'ban_reason' => $reason,
            'is_permanently_banned' => false,
        ]);
    }

    public function permanentBan(string $reason): void
    {
        $this->update([
            'banned_until' => null,
            'ban_reason' => $reason,
            'is_permanently_banned' => true,
        ]);
    }

    public function unban(): void
    {
        $this->update([
            'banned_until' => null,
            'ban_reason' => null,
            'is_permanently_banned' => false,
        ]);
    }

    public function isMuted(): bool
    {
        return $this->muted_until !== null && $this->muted_until->isFuture();
    }

    public function mute(int $hours, string $reason): void
    {
        $this->update([
            'muted_until' => now()->addHours($hours),
            'mute_reason' => $reason,
        ]);
    }

    public function unmute(): void
    {
        $this->update([
            'muted_until' => null,
            'mute_reason' => null,
        ]);
    }

    public function toggleRole(): void
    {
        $this->update([
            'role' => $this->isAdmin() ? self::ROLE_USER : self::ROLE_ADMIN,
        ]);
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class)
            ->withPivot([
                'last_read_at',
                'feedback_prompt_dismissed_at',
                'feedback_prompt_snoozed_until',
            ])
            ->withTimestamps();
    }

    public function gameAccounts(): HasMany
    {
        return $this->hasMany(GameAccount::class);
    }

    public function matchQueue(): HasOne
    {
        return $this->hasOne(MatchQueue::class);
    }

    public function partyMemberships(): HasMany
    {
        return $this->hasMany(MatchPartyMember::class);
    }

    public function activePartyMembership(): HasOne
    {
        return $this->hasOne(MatchPartyMember::class)
            ->where('invite_status', MatchPartyMember::INVITE_ACCEPTED);
    }

    public function pendingPartyInvites(): HasMany
    {
        return $this->hasMany(MatchPartyMember::class)
            ->where('invite_status', MatchPartyMember::INVITE_INVITED);
    }

    public function sentFriendships(): HasMany
    {
        return $this->hasMany(Friendship::class, 'user_id');
    }

    public function receivedFriendships(): HasMany
    {
        return $this->hasMany(Friendship::class, 'friend_id');
    }

    public function reportsFiled(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function reportsReceived(): HasMany
    {
        return $this->hasMany(Report::class, 'reported_id');
    }

    public function warnings(): HasMany
    {
        return $this->hasMany(UserWarning::class);
    }

    public function moderationActions(): HasMany
    {
        return $this->hasMany(ModerationAction::class);
    }

    public function reputationEvents(): HasMany
    {
        return $this->hasMany(ReputationEvent::class);
    }

    public function feedbackGiven(): HasMany
    {
        return $this->hasMany(UserFeedback::class, 'giver_id');
    }

    public function feedbackReceived(): HasMany
    {
        return $this->hasMany(UserFeedback::class, 'recipient_id');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocker_id');
    }

    public function blockedBy(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocked_id');
    }

    public function hasBlocked(User|int $other): bool
    {
        $otherId = $other instanceof self ? $other->id : $other;

        return UserBlock::query()
            ->where('blocker_id', $this->id)
            ->where('blocked_id', $otherId)
            ->exists();
    }

    public function isBlockedBy(User|int $other): bool
    {
        $otherId = $other instanceof self ? $other->id : $other;

        return UserBlock::query()
            ->where('blocker_id', $otherId)
            ->where('blocked_id', $this->id)
            ->exists();
    }

    public function hasBlockBetween(User|int $other): bool
    {
        $otherId = $other instanceof self ? $other->id : $other;

        return UserBlock::query()
            ->where(function ($q) use ($otherId) {
                $q->where('blocker_id', $this->id)->where('blocked_id', $otherId);
            })
            ->orWhere(function ($q) use ($otherId) {
                $q->where('blocker_id', $otherId)->where('blocked_id', $this->id);
            })
            ->exists();
    }

    /**
     * All user IDs that this user has blocked or been blocked by.
     *
     * @return list<int>
     */
    public function blockedRelationUserIds(): array
    {
        return UserBlock::query()
            ->where('blocker_id', $this->id)
            ->orWhere('blocked_id', $this->id)
            ->get(['blocker_id', 'blocked_id'])
            ->flatMap(fn (UserBlock $b) => [$b->blocker_id, $b->blocked_id])
            ->reject(fn (int $id) => $id === $this->id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, array{id: int, name: string, blocked_at: ?string}>
     */
    public function getBlockedUsersList(): Collection
    {
        return $this->blocks()
            ->with('blocked:id,name')
            ->latest()
            ->get()
            ->map(function (UserBlock $block) {
                if (! $block->blocked) {
                    return null;
                }

                return [
                    'id' => $block->blocked->id,
                    'name' => $block->blocked->name,
                    'blocked_at' => $block->created_at?->toIso8601String(),
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @return Collection<int, array{id: int, name: string, status: string, reputation_score: int, reputation_tier: string}>
     */
    public function getFriendsList(): Collection
    {
        $blockedIds = $this->blockedRelationUserIds();

        return Friendship::query()
            ->where('status', Friendship::STATUS_ACCEPTED)
            ->where(function ($query) {
                $query->where('user_id', $this->id)
                    ->orWhere('friend_id', $this->id);
            })
            ->with(['user:id,name,status,last_seen_at,reputation_score', 'friend:id,name,status,last_seen_at,reputation_score'])
            ->get()
            ->map(function (Friendship $friendship) use ($blockedIds) {
                $friend = $friendship->user_id === $this->id
                    ? $friendship->friend
                    : $friendship->user;

                if (! $friend || in_array($friend->id, $blockedIds, true)) {
                    return null;
                }

                return [
                    'id' => $friend->id,
                    'name' => $friend->name,
                    'status' => $friend->effectiveStatus(),
                    'reputation_score' => (int) ($friend->reputation_score ?? self::REPUTATION_DEFAULT),
                    'reputation_tier' => $friend->reputationTier(),
                ];
            })
            ->filter()
            ->unique('id')
            ->values();
    }
}
