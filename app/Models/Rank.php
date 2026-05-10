<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rank extends Model
{
    protected $fillable = ['game_id', 'name', 'weight'];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }
}
