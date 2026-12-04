<?php

namespace App\Actions\Tv;

use App\Actions\Rooms\RoomAction;
use App\Broadcasting\RoomEvents;
use App\Enums\RoomStatus;
use App\Games\GameRegistry;
use App\Models\Room;
use App\Models\TvScreen;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

class PairTvScreen extends RoomAction
{
    /** Wrong codes allowed per user per minute (codes are short, so guessing must stay slow). */
    public const MAX_ATTEMPTS = 10;

    public function __construct(private GameRegistry $games) {}

    /**
     * The host types the code a TV is showing; the TV then shows this room.
     * A TV shows one room at a time: pairing it again moves it to the new room.
     */
    public function handle(Room $room, User $host, string $code): TvScreen
    {
        Gate::forUser($host)->authorize('manage', $room);

        if ($room->status === RoomStatus::Closed) {
            $this->fail('tvCode', __('This room is closed.'));
        }
        if ($this->games->tvComponent($room->game) === null) {
            $this->fail('tvCode', __("This game can't be shown on a TV."));
        }

        $limiter = 'tv-pair:' . $host->id;
        if (RateLimiter::tooManyAttempts($limiter, self::MAX_ATTEMPTS)) {
            $this->fail('tvCode', __('Too many attempts. Try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($limiter)]));
        }

        $code = TvScreen::normalizeCode($code);

        return DB::transaction(function () use ($room, $host, $code, $limiter) {
            $screen = $code === '' ? null : TvScreen::where('code', $code)
                ->where('code_expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $screen) {
                RateLimiter::hit($limiter, 60);
                $this->fail('tvCode', __('No TV is showing that code. Check the code on the TV screen.'));
            }

            $screen->pairWith($room, $host);
            RoomEvents::tv($screen);

            return $screen;
        });
    }
}
