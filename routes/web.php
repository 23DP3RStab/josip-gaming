<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GameController as AdminGameController;
use App\Http\Controllers\Admin\RankController as AdminRankController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\StatsExportController as AdminStatsExportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\UserHistoryController as AdminUserHistoryController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\FriendshipController;
use App\Http\Controllers\GameAccountController;
use App\Http\Controllers\MatchmakingController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\UserBlockController;
use App\Http\Controllers\UserStatusController;
use App\Http\Controllers\WarningController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('welcome');

Route::middleware(['auth', 'not-banned'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::patch('/profile/status', [UserStatusController::class, 'update'])->name('profile.status.update');
    Route::delete('/profile/sessions', [SessionController::class, 'destroyOthers'])->name('profile.sessions.destroy-others');
    Route::delete('/profile/sessions/{session}', [SessionController::class, 'destroy'])->name('profile.sessions.destroy');

    Route::post('/blocks/{user}', [UserBlockController::class, 'store'])->name('blocks.store');
    Route::delete('/blocks/{user}', [UserBlockController::class, 'destroy'])->name('blocks.destroy');

    Route::resource('game-accounts', GameAccountController::class)
        ->only(['store', 'update', 'destroy']);

    Route::prefix('queue')->name('queue.')->group(function () {
        Route::get('/status', [MatchmakingController::class, 'status'])->name('status');
        Route::post('/join', [MatchmakingController::class, 'join'])->name('join');
        Route::post('/leave', [MatchmakingController::class, 'leave'])->name('leave');
    });

    Route::prefix('party')->name('party.')->group(function () {
        Route::get('/search-players', [PartyController::class, 'searchPlayers'])->name('search-players');
        Route::post('/invite', [PartyController::class, 'invite'])->name('invite');
        Route::post('/from-chat/{conversation}', [PartyController::class, 'createFromChat'])->name('from-chat');
        Route::post('/{party}/accept', [PartyController::class, 'accept'])->name('accept');
        Route::post('/{party}/decline', [PartyController::class, 'decline'])->name('decline');
        Route::patch('/filters', [PartyController::class, 'updateFilters'])->name('filters');
        Route::patch('/account', [PartyController::class, 'updateAccount'])->name('account');
        Route::post('/ready', [PartyController::class, 'toggleReady'])->name('ready');
        Route::delete('/members/{user}', [PartyController::class, 'kick'])->name('kick');
        Route::post('/leave', [PartyController::class, 'leave'])->name('leave');
        Route::post('/start', [PartyController::class, 'startSearch'])->name('start');
    });

    Route::prefix('chat')->name('chat.')->group(function () {
        Route::post('/private/{user}', [ChatController::class, 'startPrivateChat'])->name('private');
        Route::get('/{conversation}', [ChatController::class, 'show'])->name('show');
        Route::get('/{conversation}/poll', [ChatController::class, 'poll'])->name('poll');
        Route::patch('/{conversation}', [ChatController::class, 'update'])->name('update');
        Route::post('/{conversation}/messages', [ChatController::class, 'storeMessage'])->name('messages.store');
        Route::post('/{conversation}/leave', [ChatController::class, 'leave'])->name('leave');
        Route::post('/{conversation}/vote-stay', [ChatController::class, 'voteToStay'])->name('vote-stay');
        Route::post('/{conversation}/read', [ChatController::class, 'markAsRead'])->name('read');
    });

    Route::prefix('friends')->name('friends.')->group(function () {
        Route::get('/search', [FriendshipController::class, 'search'])->name('search');
        Route::post('/request/{user}', [FriendshipController::class, 'sendRequest'])->name('request');
        Route::post('/accept/{friendship}', [FriendshipController::class, 'acceptRequest'])->name('accept');
        Route::post('/decline/{friendship}', [FriendshipController::class, 'declineRequest'])->name('decline');
    });

    Route::post('/reports', [ReportController::class, 'store'])->name('report.store');
    Route::post('/feedback', [FeedbackController::class, 'store'])->name('feedback.store');
    Route::post('/feedback/batch', [FeedbackController::class, 'storeBatch'])->name('feedback.batch');
    Route::post('/feedback/prompts/{conversation}/dismiss', [FeedbackController::class, 'dismissPrompt'])->name('feedback.prompts.dismiss');
    Route::post('/feedback/prompts/{conversation}/snooze', [FeedbackController::class, 'snoozePrompt'])->name('feedback.prompts.snooze');
    Route::post('/warnings/{warning}/acknowledge', [WarningController::class, 'acknowledge'])->name('warnings.acknowledge');

    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/export', AdminStatsExportController::class)->name('export');

        Route::get('/users/{user}', [AdminUserHistoryController::class, 'show'])->name('users.show');
        Route::patch('/users/{user}/role', [AdminUserController::class, 'toggleRole'])->name('user.role');
        Route::post('/users/{user}/ban', [AdminUserController::class, 'ban'])->name('user.ban');
        Route::post('/users/{user}/unban', [AdminUserController::class, 'unban'])->name('user.unban');
        Route::post('/users/{user}/unmute', [AdminUserController::class, 'unmute'])->name('user.unmute');
        Route::post('/users/{user}/reputation', [AdminUserController::class, 'adjustReputation'])->name('user.reputation');
        Route::post('/users/{user}/report-ban', [AdminUserController::class, 'reportBan'])->name('user.report-ban');
        Route::post('/users/{user}/report-unban', [AdminUserController::class, 'liftReportBan'])->name('user.report-unban');

        Route::post('/games', [AdminGameController::class, 'store'])->name('games.store');
        Route::delete('/games/{game}', [AdminGameController::class, 'destroy'])->name('games.destroy');

        Route::post('/games/{game}/ranks', [AdminRankController::class, 'store'])->name('ranks.store');
        Route::delete('/ranks/{rank}', [AdminRankController::class, 'destroy'])->name('ranks.destroy');

        Route::get('/reports/{report}/transcript', [AdminReportController::class, 'transcript'])->name('reports.transcript');
        Route::patch('/reports/{report}/resolve', [AdminReportController::class, 'resolve'])->name('reports.resolve');
    });
});

require __DIR__.'/auth.php';
