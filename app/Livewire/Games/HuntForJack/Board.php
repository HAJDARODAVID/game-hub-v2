<?php

namespace App\Livewire\Games\HuntForJack;

use App\Actions\Matches\MakeMove;
use App\Games\HuntForJack\HuntForJackEngine;
use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A player's view of a Hunt for Jack match. Everything shown comes from
 * HuntForJackEngine::view(), so detectives never receive the Shadow's hidden position.
 */
class Board extends Component
{
    /** Real-time: re-render on every move in this room (Reverb). */
    protected function getListeners(): array
    {
        return ["echo-private:room.{$this->match->room_id},RoomUpdated" => 'refreshMatch'];
    }

    #[Locked]
    public GameMatch $match;

    /** Last status this browser saw, to notice when the match ends. */
    public string $seenStatus = '';

    public function mount(): void
    {
        $this->seenStatus = $this->match->status->value;
    }

    public function hydrate(): void
    {
        if (Gate::denies('view', $this->match->room)) {
            $this->redirectRoute('home');
        }
    }

    /** user id => gamertag for every player in the match */
    #[Computed]
    public function names(): array
    {
        return User::whereIn('id', $this->match->state['players'])->pluck('username', 'id')->all();
    }

    /** Move my pawn to a station with a ticket; the Shadow may make it the first half of a double move. */
    public function travel(int $station, string $ticket, bool $double = false): void
    {
        $this->resetErrorBag();

        $this->match = app(MakeMove::class)->handle($this->match, Auth::user(), [
            'station' => $station,
            'ticket' => $ticket,
            'double' => $double,
        ]);

        $this->notifyIfFinished();
    }

    /** Called on every real-time room update (Reverb), and by the slow safety-net poll. */
    public function refreshMatch(): void
    {
        $this->notifyIfFinished();
    }

    /** Let the room page know (it then offers "Play again"). */
    private function notifyIfFinished(): void
    {
        if ($this->seenStatus !== $this->match->status->value) {
            $this->seenStatus = $this->match->status->value;
            $this->dispatch('match-finished');
        }
    }

    public function render(HuntForJackEngine $engine): View
    {
        $view = $engine->view($this->match->state, Auth::id());
        $me = collect($view['detectives'])->firstWhere('player', Auth::id());

        return view('livewire.games.hunt-for-jack.board', [
            'view' => $view,
            'myDetective' => $me,
            'myStation' => $view['role'] === 'shadow' ? $view['shadow']['station'] : ($me['station'] ?? null),
            'myTickets' => $view['role'] === 'shadow' ? $view['shadow']['tickets'] : ($me['tickets'] ?? []),
            'waitingFor' => collect($view['detectives'])->where('moved', false)->map(fn ($d) => $this->names[$d['player']] ?? '?')->values()->all(),
            'canDouble' => $view['role'] === 'shadow' && $view['myTurn'] && ! $view['double']
                && $view['shadow']['tickets']['double'] > 0 && $view['round'] < $view['rounds'],
        ]);
    }
}
