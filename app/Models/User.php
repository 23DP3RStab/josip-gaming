<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function conversations() { return $this->belongsToMany(Conversation::class)->withPivot('last_read_at')->withTimestamps(); }
    public function gameAccounts() { return $this->hasMany(GameAccount::class); }

    public function sentFriendships() {
        return $this->hasMany(Friendship::class, 'user_id');
    }

    public function receivedFriendships() {
        return $this->hasMany(Friendship::class, 'friend_id');
    }

    public function getFriendsAttribute()
    {
        $friendsAsSender = $this->sentFriendships()->where('status', 'accepted')->with('friend')->get()->pluck('friend');
        $friendsAsReceiver = $this->receivedFriendships()->where('status', 'accepted')->with('user')->get()->pluck('user');
        return $friendsAsSender->merge($friendsAsReceiver);
    }

    public function isBanned(): bool {
        return $this->banned_until && now()->lessThan($this->banned_until);
    }
}
