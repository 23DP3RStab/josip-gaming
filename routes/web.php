<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GameAccountController;
use App\Http\Controllers\MatchmakingController;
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
        'lobby_id' => $lobby?->id
    ]);
})->middleware(['auth'])->name('queue.status');

    Route::post('/game-accounts', [GameAccountController::class, 'store'])->name('game-accounts.store');
    Route::post('/queue/join', [MatchmakingController::class, 'join'])->name('queue.join');
    Route::post('/queue/leave', [MatchmakingController::class, 'leave'])->name('queue.leave');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
