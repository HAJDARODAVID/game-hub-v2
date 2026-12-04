<?php

namespace App\Livewire\Tv\Games\TicTacToe;

use App\Livewire\Tv\Board as TvBoard;
use Illuminate\Contracts\View\View;

class Board extends TvBoard
{
    public function render(): View
    {
        $state = $this->match->state;

        return view('livewire.tv.games.tic-tac-toe.board', [
            'state' => $state,
            'size' => 3,
            'line' => $state['line'] ?? [],
            'turnName' => $this->names[$state['players'][$state['turn']] ?? null] ?? '',
        ]);
    }
}
