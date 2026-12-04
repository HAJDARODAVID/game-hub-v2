<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Something changed for one TV screen (paired, disconnected, or a change in its room).
 *
 * TVs are not logged in, so this goes on a PUBLIC channel named after the screen's random
 * channel_key. It carries no data: the TV just re-renders from the database, and every
 * request from the TV is checked against the secret token in its cookie.
 *
 * Dispatch it through App\Broadcasting\RoomEvents.
 */
class TvUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public string $channelKey) {}

    public function broadcastOn(): array
    {
        return [new Channel("tv.{$this->channelKey}")];
    }

    public function broadcastWith(): array
    {
        return [];
    }
}
