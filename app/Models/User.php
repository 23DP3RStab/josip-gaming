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

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'banned_until',
        'ban_reason',
        'is_permanently_banned',
        'muted_until',
        'mute_reason',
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
            'banned_until' => 'datetime',
            'is_permanently_banned' => 'boolean',
            'muted_until' => 'datetime',
        ];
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
            ->withPivot('last_read_at')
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

    /**
     * @return Collection<int, array{id: int, name: string}>
     */
    public function getFriendsList(): Collection
    {
        return Friendship::query()
            ->where('status', Friendship::STATUS_ACCEPTED)
            ->where(function ($query) {
                $query->where('user_id', $this->id)
                    ->orWhere('friend_id', $this->id);
            })
            ->with(['user:id,name', 'friend:id,name'])
            ->get()
            ->map(function (Friendship $friendship) {
                $friend = $friendship->user_id === $this->id
                    ? $friendship->friend
                    : $friendship->user;

                return $friend ? ['id' => $friend->id, 'name' => $friend->name] : null;
            })
            ->filter()
            ->unique('id')
            ->values();
    }
}
