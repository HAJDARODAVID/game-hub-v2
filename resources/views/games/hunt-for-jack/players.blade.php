{{-- The Shadow and the detectives with their tickets. Expects $view, $names --}}
@php($playing = $view['winner'] === null)
<ul class="hfj-players">
    <li class="hfj-player @if ($playing && $view['phase'] === 'shadow') hfj-player--active @endif">
        <span class="hfj-player__icon hfj-player__icon--shadow"><i class="bi bi-incognito" aria-hidden="true"></i></span>
        <span class="hfj-player__name">
            {{ $names[$view['shadow']['player']] ?? '?' }}
            <small>{{ __('the Shadow') }}@if ($view['shadow']['station'] !== null) · {{ __('station :n', ['n' => $view['shadow']['station']]) }}@endif</small>
        </span>
        <span class="hfj-player__tickets">
            @foreach ($view['shadow']['tickets'] as $ticket => $count)
                @include('games.hunt-for-jack.ticket', ['ticket' => $ticket, 'count' => $count, 'small' => true])
            @endforeach
        </span>
    </li>
    @foreach ($view['detectives'] as $detective)
        <li class="hfj-player @if ($playing && $view['phase'] === 'detectives' && ! $detective['moved']) hfj-player--active @endif" wire:key="hfj-player-{{ $detective['player'] }}">
            <span class="hfj-player__icon" style="background-color: {{ $detective['color'] }}">{{ $detective['number'] }}</span>
            <span class="hfj-player__name">
                {{ $names[$detective['player']] ?? '?' }}
                <small>
                    {{ __('station :n', ['n' => $detective['station']]) }}
                    @if ($playing && $view['phase'] === 'detectives' && $detective['moved'])
                        · <i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('moved') }}
                    @endif
                </small>
            </span>
            <span class="hfj-player__tickets">
                @foreach ($detective['tickets'] as $ticket => $count)
                    @include('games.hunt-for-jack.ticket', ['ticket' => $ticket, 'count' => $count, 'small' => true])
                @endforeach
            </span>
        </li>
    @endforeach
</ul>
