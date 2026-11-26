<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'max_party_size',
    ];

    protected function casts(): array
    {
        return [
            'max_party_size' => 'integer',
        ];
    }

    public function ranks(): HasMany
    {
        return $this->hasMany(Rank::class)->orderBy('weight')->orderBy('id');
    }

    public function gameAccounts(): HasMany
    {
        return $this->hasMany(GameAccount::class);
    }
}
