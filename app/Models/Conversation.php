<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    use HasFactory;

    public const TYPE_LOBBY = 'lobby';

    public const TYPE_GROUP = 'group';

    public const TYPE_PRIVATE = 'private';

    public const TYPE_REPORT = 'report';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CLOSED = 'closed';

    public const LOBBY_DURATION_HOURS = 12;

    protected $fillable = [
        'type',
        'game_name',
        'status',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot([
                'last_read_at',
                'feedback_prompt_dismissed_at',
                'feedback_prompt_snoozed_until',
            ])
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function report(): HasOne
    {
        return $this->hasOne(Report::class, 'report_conversation_id');
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED
            || ($this->expires_at !== null && $this->expires_at->isPast());
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isLocked(): bool
    {
        return $this->isExpired() || $this->isClosed();
    }

    public function hasParticipant(User $user): bool
    {
        if ($this->relationLoaded('users')) {
            return $this->users->contains('id', $user->id);
        }

        return $this->users()->where('users.id', $user->id)->exists();
    }

    public function canAccess(User $user): bool
    {
        if ($this->type === self::TYPE_REPORT) {
            return $user->isAdmin() || $this->hasParticipant($user);
        }

        return $this->hasParticipant($user);
    }
}
