<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_RESOLVED = 'resolved';

    public const ACTION_DISMISSED = 'dismissed';

    public const ACTION_FAKE_REPORT = 'fake_report';

    public const ACTION_WARNING = 'warning';

    public const ACTION_MUTE = 'mute';

    public const ACTION_TEMP_BAN = 'temp_ban';

    public const ACTION_PERM_BAN = 'perm_ban';

    public const PENALTY_ACTIONS = [
        self::ACTION_WARNING,
        self::ACTION_MUTE,
        self::ACTION_TEMP_BAN,
        self::ACTION_PERM_BAN,
    ];

    public const ACTIONS = [
        self::ACTION_DISMISSED,
        self::ACTION_FAKE_REPORT,
        self::ACTION_WARNING,
        self::ACTION_MUTE,
        self::ACTION_TEMP_BAN,
        self::ACTION_PERM_BAN,
    ];

    protected $fillable = [
        'reporter_id',
        'reported_id',
        'conversation_id',
        'report_conversation_id',
        'reported_message_id',
        'reason',
        'details',
        'evidence_snapshot',
        'status',
        'resolution_action',
        'resolution_note',
        'reporter_message',
        'resolved_by',
        'resolved_at',
        'reporter_dismissed_at',
    ];

    protected function casts(): array
    {
        return [
            'evidence_snapshot' => 'array',
            'resolved_at' => 'datetime',
            'reporter_dismissed_at' => 'datetime',
        ];
    }

    public function isUpheld(): bool
    {
        return in_array($this->resolution_action, self::PENALTY_ACTIONS, true);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reported(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function reportConversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'report_conversation_id');
    }

    public function reportedMessage(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'reported_message_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function warnings(): HasMany
    {
        return $this->hasMany(UserWarning::class);
    }

    public function moderationActions(): HasMany
    {
        return $this->hasMany(ModerationAction::class);
    }
}
