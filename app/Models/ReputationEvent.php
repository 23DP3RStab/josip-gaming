<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReputationEvent extends Model
{
    use HasFactory;

    public const TYPE_REPORT_UPHELD = 'report_upheld';

    public const TYPE_FAKE_REPORT = 'fake_report';

    public const TYPE_PENALTY_WARNING = 'penalty_warning';

    public const TYPE_PENALTY_MUTE = 'penalty_mute';

    public const TYPE_PENALTY_TEMP_BAN = 'penalty_temp_ban';

    public const TYPE_PENALTY_PERM_BAN = 'penalty_perm_ban';

    public const TYPE_ADMIN_ADJUSTMENT = 'admin_adjustment';

    public const TYPE_FEEDBACK_POSITIVE = 'feedback_positive';

    public const TYPE_FEEDBACK_NEGATIVE = 'feedback_negative';

    public const TYPE_FEEDBACK_UPDATED = 'feedback_updated';

    protected $fillable = [
        'user_id',
        'actor_id',
        'report_id',
        'type',
        'delta',
        'score_after',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'delta' => 'integer',
            'score_after' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
