<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchPartyMember extends Model
{
    use HasFactory;

    public const INVITE_INVITED = 'invited';

    public const INVITE_ACCEPTED = 'accepted';

    protected $fillable = [
        'party_id',
        'user_id',
        'game_account_id',
        'invite_status',
        'is_ready',
    ];

    protected function casts(): array
    {
        return [
            'is_ready' => 'boolean',
        ];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(MatchParty::class, 'party_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gameAccount(): BelongsTo
    {
        return $this->belongsTo(GameAccount::class);
    }

    public function isAccepted(): bool
    {
        return $this->invite_status === self::INVITE_ACCEPTED;
    }
}
