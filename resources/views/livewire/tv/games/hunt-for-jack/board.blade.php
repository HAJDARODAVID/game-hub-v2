@php
    $names = $this->names;
    $shadowName = $names[$view['shadow']['player']] ?? '?';
@endphp
<div class="tv-game tv-hfj" @if ($match->isPlaying()) wire:poll.30s @endif>
    <div class="tv-status @if (! $match->isPlaying()) tv-status--over @endif">
        @if ($match->isPlaying())
            @if ($view['phase'] === 'shadow')
                <i class="bi bi-incognito"></i> {{ $view['double'] ? __('The Shadow makes a double move…') : __('The Shadow is moving…') }}
            @else
                {{ __('Detectives: :names', ['names' => implode(', ', $waitingFor)]) }}
            @endif
        @elseif ($match->wasForfeited())
            {{ __(':name left the game', ['name' => $names[$match->forfeited_by] ?? '']) }}
            @if ($match->winnerIds())
                — <i class="bi bi-trophy-fill"></i>
                {{ $match->isWinner($view['shadow']['player']) ? __('the Shadow wins!') : __('the detectives win!') }}
            @endif
        @elseif ($view['winner'] === 'detectives')
            <i class="bi bi-trophy-fill"></i>
            {{ __(':name caught the Shadow (:shadow) on station :n!', ['name' => $names[$view['caughtBy']] ?? '', 'shadow' => $shadowName, 'n' => $view['shadow']['station']]) }}
        @else
            <i class="bi bi-trophy-fill"></i> {{ __(':name escaped — the Shadow wins!', ['name' => $shadowName]) }}
        @endif
    </div>

    <div class="tv-hfj__layout">
        <div class="tv-hfj__map">
            @include('games.hunt-for-jack.map', ['view' => $view, 'names' => $names])
        </div>

        <aside class="tv-hfj__side">
            <div class="tv-hfj__round">
                {{ __('Round') }} <strong>{{ $view['round'] }}</strong>/{{ $view['rounds'] }}
                @if ($match->isPlaying() && $view['shadow']['surfaced'])
                    <div class="tv-hfj__surfaced"><i class="bi bi-eye-fill"></i> {{ __('Surfaced on station :n!', ['n' => $view['shadow']['station']]) }}</div>
                @elseif ($match->isPlaying() && $view['nextReveal'])
                    <div class="tv-hfj__next">{{ __('The Shadow surfaces in round :n', ['n' => $view['nextReveal']]) }}</div>
                @endif
            </div>

            <div class="hfj-panel">
                <div class="hfj-panel__title">{{ __("The Shadow's moves") }}</div>
                @include('games.hunt-for-jack.log', ['view' => $view])
            </div>

            <div class="hfj-panel">
                @include('games.hunt-for-jack.players', ['view' => $view, 'names' => $names])
            </div>
        </aside>
    </div>
</div>
