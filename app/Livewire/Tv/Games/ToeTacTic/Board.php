<?php

namespace App\Livewire\Tv\Games\ToeTacTic;

use App\Games\ToeTacTic\ToeTacTicEngine;
use App\Livewire\Tv\Board as TvBoard;
use Illuminate\Contracts\View\View;

class Board extends TvBoard
{
    public function render(): View
    {
        $state = $this->match->state;
        $loser = $state['loser'] ?? null;

        return view('livewire.tv.games.toe-tac-tic.board', [
            'state' => $state,
            'size' => ToeTacTicEngine::SIZE,
            'line' => $state['line'] ?? [],
            'turnName' => $this->names[$state['players'][$state['turn']] ?? null] ?? '',
            'loserName' => $loser ? ($this->names[$state['players'][$loser]] ?? '') : null,
        ]);
    }
}
