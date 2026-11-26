<?php

use App\Services\ConversationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('conversations:expire-lobbies', function (ConversationService $service) {
    $count = $service->expireOverdueLobbies();
    $this->info("Expired {$count} overdue lobbies.");
})->purpose('Mark overdue matchmaking lobbies as expired');

Schedule::command('conversations:expire-lobbies')->everyFifteenMinutes();
