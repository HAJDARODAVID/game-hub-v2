<div class="tv-game" @if ($match->isPlaying()) wire:poll.30s @endif>
    <div class="tv-status @if (! $match->isPlaying()) tv-status--over @endif">
        @if ($match->isPlaying())
            {{ __(":name's turn", ['name' => $turnName]) }}
        @elseif ($match->wasForfeited())
            {{ __(':name left the game', ['name' => $this->names[$match->forfeited_by] ?? '']) }}
            @if ($match->winner_id)
                — <i class="bi bi-trophy-fill"></i> {{ __(':name wins!', ['name' => $this->names[$match->winner_id] ?? '']) }}
            @endif
        @elseif ($match->isDraw())
            {{ __("It's a draw") }}
        @else
            {{ __(':name made three in a row', ['name' => $loserName]) }}
            — <i class="bi bi-trophy-fill"></i> {{ __(':name wins!', ['name' => $this->names[$match->winner_id] ?? '']) }}
        @endif
    </div>

    @if ($match->isPlaying())
        <p class="tv-rule">{{ __("Don't make three in a row — whoever does, loses.") }}</p>
    @endif

    @include('livewire.tv.games.partials.xo-grid', ['lineClass' => 'lose', 'names' => $this->names])
</div>
