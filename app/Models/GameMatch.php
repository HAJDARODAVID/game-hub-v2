<?php

namespace App\Models;

use App\Enums\MatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single round played in a room. ("Match" is a reserved word in PHP.)
 */
class GameMatch extends Model
{
    protected $fillable = ['room_id', 'status', 'state', 'winner_id', 'winner_ids', 'forfeited_by', 'rematch_votes', 'started_at', 'finished_at'];

    protected $attributes = [
        'status' => 'playing',
    ];

    protected function casts(): array
    {
        return [
            'status' => MatchStatus::class,
            'state' => 'array',
            'winner_ids' => 'array',
            'rematch_votes' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function isPlaying(): bool
    {
        return $this->status === MatchStatus::Playing;
    }

    public function isDraw(): bool
    {
        return $this->status === MatchStatus::Finished && $this->winnerIds() === [] && $this->forfeited_by === null;
    }

    /**
     * Everyone who won: one player, a whole team, or nobody (draw / still playing).
     *
     * @return list<int>
     */
    public function winnerIds(): array
    {
        if ($this->winner_ids) {
            return array_map('intval', $this->winner_ids);
        }

        return $this->winner_id !== null ? [(int) $this->winner_id] : [];
    }

    public function isWinner(User|int $user): bool
    {
        return in_array($user instanceof User ? $user->id : $user, $this->winnerIds(), true);
    }

    /** Ended because a player left mid-game. */
    public function wasForfeited(): bool
    {
        return $this->forfeited_by !== null;
    }

    /** @return list<int> user ids who asked for a rematch */
    public function rematchVotes(): array
    {
        return array_map('intval', $this->rematch_votes ?? []);
    }

    public function hasRematchVote(User $user): bool
    {
        return in_array($user->id, $this->rematchVotes(), true);
    }
}
