<?php

namespace App\Games;

use App\Games\Contracts\GameEngine;
use App\Games\Contracts\HasTvDisplay;
use App\Games\HuntForJack\HuntForJackEngine;
use App\Games\TicTacToe\TicTacToeEngine;
use App\Games\ToeTacTic\ToeTacTicEngine;
use App\Models\Game;
use InvalidArgumentException;

/**
 * Maps a game's slug to the engine that implements its rules.
 * To add a game: write an engine + board component, register it here, seed the games row.
 */
class GameRegistry
{
    /** @var array<string, class-string<GameEngine>> */
    private const ENGINES = [
        'tic-tac-toe' => TicTacToeEngine::class,
        'toe-tac-tic' => ToeTacTicEngine::class,
        'hunt-for-jack' => HuntForJackEngine::class,
    ];

    public function has(Game|string $game): bool
    {
        return isset(self::ENGINES[$this->slug($game)]);
    }

    public function for(Game|string $game): GameEngine
    {
        $slug = $this->slug($game);

        if (! isset(self::ENGINES[$slug])) {
            throw new InvalidArgumentException("No engine registered for game [{$slug}].");
        }

        return app(self::ENGINES[$slug]);
    }

    /** Livewire component for the TV view, or null when the game can't be shown on a TV. */
    public function tvComponent(Game|string $game): ?string
    {
        if (! $this->has($game)) {
            return null;
        }

        $engine = $this->for($game);

        return $engine instanceof HasTvDisplay ? $engine->tvComponent() : null;
    }

    private function slug(Game|string $game): string
    {
        return $game instanceof Game ? $game->slug : $game;
    }
}
