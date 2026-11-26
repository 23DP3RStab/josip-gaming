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

    protected $fillable = [
        'user_id',
        'game_account_id',
        'game_id',
        'rank_id',
        'mood',
        'mic_required',
        'language',
        'lobby_size',
    ];

    protected function casts(): array
    {
        return [
            'mic_required' => 'boolean',
            'lobby_size' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
