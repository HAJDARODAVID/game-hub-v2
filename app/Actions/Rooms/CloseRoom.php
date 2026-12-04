<?php

namespace App\Actions\Rooms;

use App\Broadcasting\RoomEvents;
use App\Enums\InviteStatus;
use App\Enums\MatchStatus;
use App\Enums\RoomStatus;
use App\Games\Contracts\DecidesForfeits;
use App\Games\GameRegistry;
use App\Games\GameResult;
use App\Models\GameMatch;
use App\Models\Room;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CloseRoom extends RoomAction
{
    public function __construct(private GameRegistry $games) {}

    /**
     * Close a room:
     *  - waiting room: only the host can close it
     *  - during a match: any player can leave; they forfeit, their opponent wins
     *  - after a match: any player can close it (instead of a rematch)
     * Pending invites are cancelled; the room stays in the history of everyone who was seated in it.
     */
    public function handle(Room $room, User $user): void
    {
        DB::transaction(function () use ($room, $user) {
            $room = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();

            match ($room->status) {
                RoomStatus::Closed => $this->fail('room', __('This room is already closed.')),
                RoomStatus::Waiting => Gate::forUser($user)->authorize('manage', $room),
                RoomStatus::Playing, RoomStatus::Finished => $room->hasPlayer($user) ?: throw new AuthorizationException(),
            };

            if ($room->status === RoomStatus::Playing) {
                $this->forfeit($room, $user);
            }

            $room->update(['status' => RoomStatus::Closed, 'closed_at' => now()]);

            $cancelledInvitees = $room->invites()->pending()->pluck('invitee_id');
            $room->invites()->pending()->update([
                'status' => InviteStatus::Cancelled,
                'responded_at' => now(),
            ]);

            RoomEvents::changed($room, $cancelledInvitees);
        });
    }

    /**
     * End the running match: the leaving player loses. Team games decide who wins
     * (see DecidesForfeits); otherwise a lone opponent wins and with several nobody does.
     */
    private function forfeit(Room $room, User $leaver): void
    {
        $match = $room->matches()->where('status', MatchStatus::Playing)->latest('id')->lockForUpdate()->first();

        if (! $match) {
            return;
        }

        $result = $this->forfeitResult($room, $match, $leaver);

        $match->update([
            'status' => MatchStatus::Finished,
            'winner_id' => $result->winnerId,
            'winner_ids' => $result->winnerIds ?: null,
            'forfeited_by' => $leaver->id,
            'finished_at' => now(),
        ]);
    }

    private function forfeitResult(Room $room, GameMatch $match, User $leaver): GameResult
    {
        $engine = $this->games->has($room->game) ? $this->games->for($room->game) : null;

        if ($engine instanceof DecidesForfeits) {
            return $engine->forfeitResult($match->state, $leaver->id);
        }

        $opponents = $room->players()->where('user_id', '!=', $leaver->id)->pluck('user_id');

        return $opponents->count() === 1 ? GameResult::win((int) $opponents->first()) : GameResult::draw();
    }
}
