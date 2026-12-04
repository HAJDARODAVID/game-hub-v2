<?php

namespace App\Livewire\Tv;

use App\Enums\RoomStatus;
use App\Games\GameRegistry;
use App\Models\TvScreen;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The whole TV page: a pairing code while not paired, otherwise the paired room
 * (waiting screen, then the game's TV board).
 */
class Screen extends Component
{
    #[Locked]
    public TvScreen $screen;

    /** Real-time: pairing changes and everything that happens in the paired room (Reverb, public channel). */
    protected function getListeners(): array
    {
        return ["echo:tv.{$this->screen->channel_key},TvUpdated" => '$refresh'];
    }

    /** Every follow-up request must come from the TV itself (secret token in its cookie). */
    public function hydrate(): void
    {
        if (! $this->screen->ownsToken(request()->cookie(TvScreen::COOKIE))) {
            abort(403);
        }
    }

    public function render(GameRegistry $games): View
    {
        $screen = $this->screen;
        $screen->markSeen();

        $room = $screen->room;

        // The room is over: forget it and offer a new code
        if ($room && $room->status === RoomStatus::Closed) {
            $screen->unpair();
            $room = null;
        }

        if (! $room && ! $screen->hasValidCode()) {
            $screen->issueCode();
        }

        $room?->loadMissing('game', 'host');

        return view('livewire.tv.screen', [
            'room' => $room,
            'players' => $room?->players()->with('user')->orderBy('seat')->get() ?? collect(),
            'match' => $room?->latestMatch()->first(),
            'tvComponent' => $room ? $games->tvComponent($room->game) : null,
        ]);
    }
}
