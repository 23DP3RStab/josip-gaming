<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchQueue extends Model
{
    use HasFactory;

    public const MOODS = ['casual', 'competitive'];

    public const LANGUAGES = ['en', 'lv', 'ru', 'de'];

    public const LOBBY_SIZES = [2, 3, 5];

    public const POOL_LOW = 'low';

    public const POOL_STANDARD = 'standard';

    public const POOL_TRUSTED_ONLY = 'trusted_only';

    public const POOLS = [
        self::POOL_LOW,
        self::POOL_STANDARD,
        self::POOL_TRUSTED_ONLY,
    ];

    protected $fillable = [
        'user_id',
        'party_id',
        'game_account_id',
        'game_id',
        'rank_id',
        'mood',
        'mic_required',
        'language',
        'lobby_size',
        'reputation_pool',
        'strict_rank',
    ];

    protected function casts(): array
    {
        return [
            'mic_required' => 'boolean',
            'lobby_size' => 'integer',
            'strict_rank' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(MatchParty::class, 'party_id');
    }

    public function gameAccount(): BelongsTo
    {
        return $this->belongsTo(GameAccount::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }
}
