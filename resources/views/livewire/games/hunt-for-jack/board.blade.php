@use('App\Games\HuntForJack\CityMap')
@use('App\Games\HuntForJack\HuntForJackEngine')
@php
    $names = $this->names;
    $me = auth()->id();
    $playing = $match->isPlaying();
    $shadowName = $names[$view['shadow']['player']] ?? '?';
    $caughtAt = $view['winner'] === 'detectives' ? $view['shadow']['station'] : null;
@endphp
{{-- Moves arrive in real time (Reverb); slow polling while the match runs is only a safety net --}}
<div class="card catalogue mb-3" @if ($playing) wire:poll.30s="refreshMatch" @endif
    x-data="{
        sel: null,
        double: false,
        zoom: window.innerWidth < 768,
        pick(station) {
            this.sel = this.sel === station ? null : station;
            if (this.sel !== null) this.$nextTick(() => this.$refs.moves?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }));
        },
        go(station, ticket) {
            this.$wire.travel(station, ticket, this.double);
            this.sel = null;
            this.double = false;
        },
        center() {
            const box = this.$refs.map, focus = JSON.parse(box.dataset.focus || 'null');
            if (! focus || box.scrollWidth <= box.clientWidth) return;
            const scale = box.querySelector('svg').clientWidth / {{ CityMap::WIDTH }};
            box.scrollLeft = focus[0] * scale - box.clientWidth / 2;
            box.scrollTop = focus[1] * scale - box.clientHeight / 2;
        },
    }">
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
        <span>{{ mb_strtoupper(__('Game')) }}</span>
        <span class="ttt-status text-end @if ($view['myTurn']) ttt-status--mine @endif">
            @if ($playing)
                @if ($view['myTurn'])
                    @if ($view['role'] === 'shadow')
                        {{ $view['double'] ? __('Your turn — second move of your double move') : __('Your turn — move the Shadow') }}
                    @else
                        {{ __('Your turn — move your detective') }}
                    @endif
                @elseif ($view['phase'] === 'shadow')
                    {{ __('The Shadow is moving…') }}
                @else
                    {{ __('Waiting for :names', ['names' => implode(', ', $waitingFor)]) }}
                @endif
            @elseif ($match->wasForfeited())
                @if ($match->forfeited_by === $me)
                    {{ __('You left the game') }}
                @elseif ($match->isWinner($me))
                    <i class="bi bi-trophy-fill me-1"></i>{{ __(':name left the game — you win!', ['name' => $names[$match->forfeited_by] ?? '']) }}
                @else
                    {{ __(':name left the game', ['name' => $names[$match->forfeited_by] ?? '']) }}
                @endif
            @elseif ($view['winner'] === 'detectives')
                @if ($view['caughtBy'] === $me)
                    <i class="bi bi-trophy-fill me-1"></i>{{ __('You caught the Shadow on station :n!', ['n' => $caughtAt]) }}
                @elseif ($view['role'] === 'shadow')
                    {{ __(':name caught you on station :n', ['name' => $names[$view['caughtBy']] ?? '', 'n' => $caughtAt]) }}
                @else
                    <i class="bi bi-trophy-fill me-1"></i>{{ __(':name caught the Shadow on station :n — detectives win!', ['name' => $names[$view['caughtBy']] ?? '', 'n' => $caughtAt]) }}
                @endif
            @elseif ($view['role'] === 'shadow')
                <i class="bi bi-trophy-fill me-1"></i>{{ __('You escaped — you win!') }}
            @else
                {{ __(':name escaped — the Shadow wins', ['name' => $shadowName]) }}
            @endif
        </span>
    </div>

    <div class="card-body">
        {{-- Who am I --}}
        @if ($view['role'] === 'shadow')
            <div class="hfj-role hfj-role--shadow mb-3">
                <span class="hfj-player__icon hfj-player__icon--shadow"><i class="bi bi-incognito" aria-hidden="true"></i></span>
                <div>
                    <strong>{{ __('You are the Shadow') }}</strong>
                    <div class="small text-white-50">{{ __('Stay hidden for :n rounds. Everyone sees which ticket you use, and you surface in rounds :reveals.', ['n' => $view['rounds'], 'reveals' => implode(', ', HuntForJackEngine::REVEAL_ROUNDS)]) }}</div>
                </div>
            </div>
        @elseif ($view['role'] === 'detective')
            <div class="hfj-role mb-3" style="border-left-color: {{ $myDetective['color'] }}">
                <span class="hfj-player__icon" style="background-color: {{ $myDetective['color'] }}">{{ $myDetective['number'] }}</span>
                <div>
                    <strong>{{ __('You are a detective') }}</strong>
                    <div class="small text-white-50">{{ __('Land on the station where :name is hiding. Every ticket you use goes to the Shadow.', ['name' => $shadowName]) }}</div>
                </div>
            </div>
        @endif

        {{-- Round tracker --}}
        <div class="hfj-round mb-3">
            <span>{{ __('Round') }} <strong>{{ $view['round'] }}</strong>/{{ $view['rounds'] }}</span>
            @if ($playing && $view['shadow']['surfaced'])
                <span class="hfj-round__surfaced"><i class="bi bi-eye-fill me-1"></i>{{ __('The Shadow surfaced on station :n!', ['n' => collect($view['log'])->last()['station']]) }}</span>
            @elseif ($playing && $view['nextReveal'])
                <span class="text-white-50">· {{ __('the Shadow surfaces in round :n', ['n' => $view['nextReveal']]) }}</span>
            @endif
        </div>

        {{-- Phone: moves, map, the rest. Desktop: map on the left, moves and the rest on the right --}}
        <div class="hfj-layout">
            {{-- Map --}}
            <div class="hfj-layout__map">
                <div class="hfj-map" :class="{ 'hfj-map--zoom': zoom }" x-ref="map" x-init="$nextTick(() => center())"
                    data-focus="{{ json_encode($myStation ? CityMap::STATIONS[$myStation] : null) }}">
                    @include('games.hunt-for-jack.map', [
                        'view' => $view,
                        'names' => $names,
                        'targets' => $view['moves'],
                        'myStation' => $myStation,
                    ])
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                    <div class="hfj-legend">
                        <span class="hfj-legend__item hfj-legend__item--taxi">{{ __('Cab') }}</span>
                        <span class="hfj-legend__item hfj-legend__item--bus">{{ __('Omnibus') }}</span>
                        <span class="hfj-legend__item hfj-legend__item--metro">{{ __('Underground') }}</span>
                        <span class="hfj-legend__item hfj-legend__item--boat">{{ __('River boat (hidden ticket)') }}</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-dark" @click="zoom = ! zoom; if (zoom) $nextTick(() => center())">
                        <i class="bi" :class="zoom ? 'bi-arrows-angle-contract' : 'bi-zoom-in'"></i>
                        <span x-text="zoom ? @js(__('Whole map')) : @js(__('Zoom in'))"></span>
                    </button>
                </div>
            </div>

            {{-- Possible moves (my turn only) --}}
            @if ($view['myTurn'] || $errors->has('move'))
            <div class="hfj-layout__turn">
                @if ($view['myTurn'])
                    <div class="hfj-panel hfj-panel--turn" x-ref="moves">
                        <div class="hfj-panel__title">{{ __('Where to? You are on station :n', ['n' => $myStation]) }}</div>

                        @if ($canDouble)
                            <button type="button" class="btn btn-sm w-100 mb-2" :class="double ? 'btn-gh-orange' : 'btn-outline-light rounded-0'"
                                @click="double = ! double" :aria-pressed="double">
                                <i class="bi bi-fast-forward-fill me-1"></i>
                                <span x-text="double ? @js(__('Double move: pick your first move')) : @js(__('Use a double move (:n left)', ['n' => $view['shadow']['tickets']['double']]))"></span>
                            </button>
                        @endif

                        <div class="small text-white-50 mb-2" x-show="sel !== null" x-cloak>
                            {{ __('Station') }} <span x-text="sel"></span> ·
                            <a href="#" class="link-light" @click.prevent="sel = null">{{ __('show all') }}</a>
                        </div>

                        <ul class="hfj-moves">
                            @foreach ($view['moves'] as $station => $tickets)
                                <li class="hfj-move" wire:key="hfj-move-{{ $station }}"
                                    x-show="sel === null || sel === {{ $station }}" :class="{ 'hfj-move--selected': sel === {{ $station }} }">
                                    <span class="hfj-move__station">{{ $station }}</span>
                                    <span class="d-flex flex-wrap gap-1">
                                        @foreach ($tickets as $ticket)
                                            <button type="button" class="hfj-ticket-btn hfj-ticket-btn--{{ $ticket }}"
                                                @click="go({{ $station }}, '{{ $ticket }}')" wire:loading.attr="disabled" wire:target="travel"
                                                aria-label="{{ __('Go to station :n by :ticket', ['n' => $station, 'ticket' => HuntForJackEngine::ticketLabel($ticket)]) }}">
                                                <i class="bi {{ HuntForJackEngine::ticketIcon($ticket) }}" aria-hidden="true"></i>
                                                {{ HuntForJackEngine::ticketLabel($ticket) }}
                                            </button>
                                        @endforeach
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @error('move')
                    <div class="alert alert-danger rounded-0 small mt-2 mb-0">{{ $message }}</div>
                @enderror
            </div>
            @endif

            {{-- Tickets, the Shadow's log, players --}}
            <div class="hfj-layout__side">
                @if ($view['role'])
                    <div class="hfj-panel">
                        <div class="hfj-panel__title">{{ __('Your tickets') }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($myTickets as $ticket => $count)
                                @include('games.hunt-for-jack.ticket', ['ticket' => $ticket, 'count' => $count])
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="hfj-panel">
                    <div class="hfj-panel__title">{{ __("The Shadow's moves") }}</div>
                    @include('games.hunt-for-jack.log', ['view' => $view])
                </div>

                <div class="hfj-panel">
                    <div class="hfj-panel__title">{{ __('Players') }}</div>
                    @include('games.hunt-for-jack.players', ['view' => $view, 'names' => $names])
                </div>
            </div>
        </div>
    </div>
</div>
