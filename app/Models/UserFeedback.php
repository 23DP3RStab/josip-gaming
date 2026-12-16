<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserFeedback extends Model
{
    use HasFactory;

    protected $table = 'user_feedback';

    public const RATING_POSITIVE = 1;

    public const RATING_NEGATIVE = -1;

    public const COOLDOWN_DAYS = 7;

    public const PROMPT_DELAY_MINUTES = 60;

    public const PROMPT_LEAVE_MIN_MINUTES = 15;

    public const PROMPT_MAX_AGE_HOURS = 48;

    public const PROMPT_SNOOZE_MINUTES = 60;

    public const POSITIVE_TAGS = [
        'good_comms',
        'team_player',
        'friendly',
        'skilled',
        'shotcaller',
    ];

    public const NEGATIVE_TAGS = [
        'toxic',
        'afk_griefing',
        'unresponsive',
        'bad_comms',
    ];

    protected $fillable = [
        'giver_id',
        'recipient_id',
        'conversation_id',
        'rating',
        'weight',
        'tags',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'weight' => 'integer',
            'tags' => 'array',
        ];
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'giver_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
