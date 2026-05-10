<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    protected $fillable = ['name', 'max_party_size'];

    public function ranks()
    {
        return $this->hasMany(Rank::class);
    }

    public function gameAccounts()
    {
        return $this->hasMany(GameAccount::class);
    }
}
