<?php

namespace App\Livewire\Tv;

use App\Models\GameMatch;
use App\Models\TvScreen;
use App\Models\User;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Base for a game's read-only TV board (see App\Games\Contracts\HasTvDisplay).
 * Handles access (only the paired TV may see the match) and real-time refreshes;
 * a game's TV board only needs a render() method.
 */
abstract class Board extends Component
{
    #[Locked]
    public GameMatch $match;

    #[Locked]
    public TvScreen $screen;

    protected function getListeners(): array
    {
        return ["echo:tv.{$this->screen->channel_key},TvUpdated" => '$refresh'];
    }

    /**
     * Only the TV paired to this match's room may load it. When the TV was just disconnected
     * the page (Screen) re-renders without this board, so here we simply stop rendering.
     */
    public function hydrate(): void
    {
        if (! $this->screen->ownsToken(request()->cookie(TvScreen::COOKIE))) {
            abort(403);
        }
        if ($this->screen->room_id !== $this->match->room_id) {
            $this->skipRender();
        }
    }

    /** user id => gamertag for the match's players */
    #[Computed]
    public function names(): array
    {
        return User::whereIn('id', array_values($this->match->state['players'] ?? []))->pluck('username', 'id')->all();
    }
}
