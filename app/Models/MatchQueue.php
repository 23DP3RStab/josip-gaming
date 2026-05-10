<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MatchQueue extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'game_account_id',
        'game_id',
        'rank_id',
        'mood',
        'mic_required',
        'language',
        'lobby_size'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function gameAccount()
    {
        return $this->belongsTo(GameAccount::class);
    }

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function rank()
    {
        return $this->belongsTo(Rank::class);
    }
}
