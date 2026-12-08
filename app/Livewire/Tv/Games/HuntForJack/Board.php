<?php

namespace App\Livewire\Tv\Games\HuntForJack;

use App\Games\HuntForJack\HuntForJackEngine;
use App\Livewire\Tv\Board as TvBoard;
use Illuminate\Contracts\View\View;

/**
 * The shared screen: everything the detectives may see, nothing more. The TV is a viewer
 * without a seat, so the Shadow only appears while surfaced (and after the match).
 */
class Board extends TvBoard
{
    public function render(HuntForJackEngine $engine): View
    {
        $view = $engine->view($this->match->state, null);

        return view('livewire.tv.games.hunt-for-jack.board', [
            'view' => $view,
            'waitingFor' => collect($view['detectives'])->where('moved', false)->map(fn ($d) => $this->names[$d['player']] ?? '?')->values()->all(),
        ]);
    }
}
