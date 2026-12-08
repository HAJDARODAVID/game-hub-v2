<?php

use App\Http\Controllers\GameController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HuntForJackMapController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TvController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes();

// TV display: no login, the TV is paired to a room with a code (see App\Models\TvScreen)
Route::get('/tv', [TvController::class, 'show'])->middleware('throttle:30,1')->name('tv');

// Hunt for Jack board artwork (an image; public so the TV can load it)
Route::get('/games/hunt-for-jack/board.svg', HuntForJackMapController::class)->name('hunt-for-jack.map');

Route::middleware('auth')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/games/{game}', [GameController::class, 'lobby'])->name('games.lobby');
    Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');
    Route::view('/invites', 'invites.index')->name('invites.index');
});
