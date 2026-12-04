<?php

namespace App\Games;

final readonly class GameResult
{
    /**
     * @param  list<int>  $winnerIds  everyone who won (empty for a draw)
     * @param  int|null  $winnerId  the single winner, or null for a draw or a team win
     */
    private function __construct(
        public array $winnerIds,
        public ?int $winnerId,
    ) {}

    public static function win(int $winnerId): self
    {
        return new self([$winnerId], $winnerId);
    }

    /**
     * Several players win together (a team).
     *
     * @param  list<int>  $winnerIds
     */
    public static function team(array $winnerIds): self
    {
        $winnerIds = array_values(array_unique(array_map('intval', $winnerIds)));

        return count($winnerIds) === 1 ? self::win($winnerIds[0]) : new self($winnerIds, null);
    }

    public static function draw(): self
    {
        return new self([], null);
    }

    public function isDraw(): bool
    {
        return $this->winnerIds === [];
    }
}
