<?php

namespace App\Games;

use App\Enums\MatchStatus;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\User;

/**
 * A player's record in one game, counted from finished matches in rooms they were seated in.
 * A win is being the winner or part of the winning team (winner_ids). A forfeit counts as
 * a loss for the player who left and a win for whoever the game gives the match to.
 */
final readonly class PlayerStats
{
    public function __construct(
        public int $played,
        public int $wins,
        public int $losses,
        public int $draws,
    ) {}

    public static function for(User $user, Game $game): self
    {
        $finished = fn () => GameMatch::query()
            ->where('status', MatchStatus::Finished)
            ->whereHas('room', fn ($r) => $r
                ->where('game_id', $game->id)
                ->whereHas('players', fn ($p) => $p->where('user_id', $user->id)));

        $played = $finished()->count();

        // A win is being the winner, or one of the winning team (winner_ids)
        $wins = $finished()
            ->where(fn ($q) => $q->where('winner_id', $user->id)->orWhereJsonContains('winner_ids', $user->id))
            ->count();

        $draws = $finished()
            ->whereNull('winner_id')
            ->whereNull('forfeited_by')
            ->where(fn ($q) => $q->whereNull('winner_ids')->orWhereJsonLength('winner_ids', 0))
            ->count();

        return new self($played, $wins, $played - $wins - $draws, $draws);
    }

    /** Wins as a whole percentage of matches played (0 when nothing played yet). */
    public function winRate(): int
    {
        return $this->played > 0 ? (int) round($this->wins / $this->played * 100) : 0;
    }
}
