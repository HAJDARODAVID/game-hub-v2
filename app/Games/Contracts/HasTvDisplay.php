<?php

namespace App\Games\Contracts;

/**
 * Optional, for engines whose board can also be shown on a TV (a shared screen in the room).
 * The TV component is read-only: players still move from their own device.
 */
interface HasTvDisplay
{
    /**
     * Livewire component that draws the board on a TV, e.g. "tv.games.tic-tac-toe.board".
     * It receives `match` (App\Models\GameMatch) and `screen` (App\Models\TvScreen);
     * extend App\Livewire\Tv\Board to get access checks and real-time updates for free.
     */
    public function tvComponent(): string;
}
