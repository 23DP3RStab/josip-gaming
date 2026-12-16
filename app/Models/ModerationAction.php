<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModerationAction extends Model
{
    use HasFactory;

    public const ACTION_WARNING = 'warning';

    public const ACTION_MUTE = 'mute';

    public const ACTION_TEMP_BAN = 'temp_ban';

    public const ACTION_PERM_BAN = 'perm_ban';

    public const ACTION_UNMUTE = 'unmute';

    public const ACTION_UNBAN = 'unban';

    public const ACTION_REPORT_BAN = 'report_ban';

    public const ACTION_REPORT_UNBAN = 'report_unban';

    public const PENALTY_ACTIONS = [
        self::ACTION_WARNING,
        self::ACTION_MUTE,
        self::ACTION_TEMP_BAN,
        self::ACTION_PERM_BAN,
    ];

    protected $fillable = [
        'user_id',
        'admin_id',
        'report_id',
        'action',
        'duration_hours',
        'duration_days',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'duration_hours' => 'integer',
            'duration_days' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
