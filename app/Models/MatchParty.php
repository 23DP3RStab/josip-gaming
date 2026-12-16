<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MatchParty extends Model
{
    use HasFactory;

    public const STATUS_FORMING = 'forming';

    public const STATUS_SEARCHING = 'searching';

    public const MAX_PARTY_MEMBERS = 4;

    protected $fillable = [
        'leader_id',
        'source_conversation_id',
        'game_id',
        'mood',
        'language',
        'lobby_size',
        'mic_required',
        'trusted_only',
        'strict_rank',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'lobby_size' => 'integer',
            'mic_required' => 'boolean',
            'trusted_only' => 'boolean',
            'strict_rank' => 'boolean',
        ];
    }

    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    public function sourceConversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'source_conversation_id');
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(MatchPartyMember::class, 'party_id');
    }

    public function acceptedMembers(): HasMany
    {
        return $this->hasMany(MatchPartyMember::class, 'party_id')
            ->where('invite_status', MatchPartyMember::INVITE_ACCEPTED);
    }

    public function pendingInvites(): HasMany
    {
        return $this->hasMany(MatchPartyMember::class, 'party_id')
            ->where('invite_status', MatchPartyMember::INVITE_INVITED);
    }

    public function queueEntries(): HasMany
    {
        return $this->hasMany(MatchQueue::class, 'party_id');
    }

    public function isSearching(): bool
    {
        return $this->status === self::STATUS_SEARCHING;
    }

    public function isLeader(User $user): bool
    {
        return (int) $this->leader_id === $user->id;
    }
}
