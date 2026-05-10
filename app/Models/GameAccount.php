<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameAccount extends Model
{
    protected $fillable = ['game_id', 'rank_id', 'in_game_name', 'region'];

    public function user()
    {
        return $this->belongsTo(User::class);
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
