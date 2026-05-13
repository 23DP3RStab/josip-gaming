<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GameAccountController;
use App\Http\Controllers\MatchmakingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\FriendshipController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ReportController;
use App\Http\Middleware\AdminMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard', [
            'gameAccounts' => Auth::user()->gameAccounts()->get()
        ]);
    })->name('dashboard');

    Route::get('/queue/status', function () {
        if (!Auth::check()) {
            return response()->json(['matched' => false]);
        }

        $lobby = Auth::user()->conversations()
            ->where('conversations.type', 'lobby')
            ->where('conversations.status', 'active')
            ->first();

        return response()->json([
            'matched' => !!$lobby,
            'lobby_id' => $lobby?->id,
            'game_name' => $lobby?->game_name
        ]);
    })->middleware(['auth'])->name('queue.status');

    Route::middleware(AdminMiddleware::class)->group(function () {
        Route::get('/admin', [AdminController::class, 'index'])->name('admin.dashboard');
        Route::patch('/admin/users/{user}/role', [AdminController::class, 'toggleUserRole'])->name('admin.user.role');
        Route::post('/admin/users/{user}/ban', [AdminController::class, 'banUser'])->name('admin.user.ban');
        Route::post('/admin/users/{user}/unban', [AdminController::class, 'unbanUser'])->name('admin.user.unban');
        Route::get('/admin/export', [AdminController::class, 'exportStats'])->name('admin.export');
        Route::post('/admin/games', [AdminController::class, 'storeGame'])->name('admin.games.store');
        Route::delete('/admin/games/{game}', [AdminController::class, 'destroyGame'])->name('admin.games.destroy');
        Route::post('/admin/games/{game}/ranks', [AdminController::class, 'storeRank'])->name('admin.ranks.store');
        Route::delete('/admin/ranks/{rank}', [AdminController::class, 'destroyRank'])->name('admin.ranks.destroy');
        Route::patch('/admin/reports/{report}/resolve', [AdminController::class, 'resolveReport'])->name('admin.reports.resolve');
    });

    Route::post('/game-accounts', [GameAccountController::class, 'store'])->name('game-accounts.store');
    Route::post('/queue/join', [MatchmakingController::class, 'join'])->name('queue.join');
    Route::post('/queue/leave', [MatchmakingController::class, 'leave'])->name('queue.leave');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{conversation}/messages', [ChatController::class, 'storeMessage'])->name('chat.messages.store');
    Route::post('/chat/{conversation}/leave', [ChatController::class, 'leave'])->name('chat.leave');
    Route::post('/chat/{conversation}/vote-stay', [ChatController::class, 'voteToStay'])->name('chat.vote-stay');
    Route::patch('/chat/{conversation}', [ChatController::class, 'update'])->name('chat.update');
    Route::post('/chat/{conversation}/read', [ChatController::class, 'markAsRead'])->name('chat.read');
    Route::resource('game-accounts', GameAccountController::class)->only(['store', 'update', 'destroy']);
    Route::get('/friends/search', [FriendshipController::class, 'search'])->name('friends.search');
    Route::post('/friends/request/{user}', [FriendshipController::class, 'sendRequest'])->name('friends.request');
    Route::post('/friends/accept/{friendship}', [FriendshipController::class, 'acceptRequest'])->name('friends.accept');
    Route::post('/friends/decline/{friendship}', [FriendshipController::class, 'declineRequest'])->name('friends.decline');
    Route::post('/chat/private/{user}', [ChatController::class, 'startPrivateChat'])->name('chat.private');
    Route::post('/reports', [ReportController::class, 'store'])->name('report.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
