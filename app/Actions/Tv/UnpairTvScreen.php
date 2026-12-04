<?php

namespace App\Actions\Tv;

use App\Broadcasting\RoomEvents;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class UnpairTvScreen
{
    /** The host disconnects a TV from the room; the TV goes back to showing a pairing code. */
    public function handle(Room $room, User $host, int $screenId): void
    {
        Gate::forUser($host)->authorize('manage', $room);

        $screen = $room->tvScreens()->findOrFail($screenId);
        $screen->unpair();

        RoomEvents::tv($screen);
    }
}
