@use('App\Games\ShadowChase\CityMap')
@use('App\Games\ShadowChase\ShadowChaseEngine')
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
        fit: false,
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
            <div class="sc-role sc-role--shadow mb-3">
                <span class="sc-player__icon sc-player__icon--shadow"><i class="bi bi-incognito" aria-hidden="true"></i></span>
                <div>
                    <strong>{{ __('You are the Shadow') }}</strong>
                    <div class="small text-white-50">{{ __('Stay hidden for :n rounds. Everyone sees which ticket you use, and you surface in rounds :reveals.', ['n' => $view['rounds'], 'reveals' => implode(', ', ShadowChaseEngine::REVEAL_ROUNDS)]) }}</div>
                </div>
            </div>
        @elseif ($view['role'] === 'detective')
            <div class="sc-role mb-3" style="border-left-color: {{ $myDetective['color'] }}">
                <span class="sc-player__icon" style="background-color: {{ $myDetective['color'] }}">{{ $myDetective['number'] }}</span>
                <div>
                    <strong>{{ __('You are a detective') }}</strong>
                    <div class="small text-white-50">{{ __('Land on the station where :name is hiding. Every ticket you use goes to the Shadow.', ['name' => $shadowName]) }}</div>
                </div>
            </div>
        @endif

        {{-- Round tracker --}}
        <div class="sc-round mb-3">
            <span>{{ __('Round') }} <strong>{{ $view['round'] }}</strong>/{{ $view['rounds'] }}</span>
            @if ($playing && $view['shadow']['surfaced'])
                <span class="sc-round__surfaced"><i class="bi bi-eye-fill me-1"></i>{{ __('The Shadow surfaced on station :n!', ['n' => collect($view['log'])->last()['station']]) }}</span>
            @elseif ($playing && $view['nextReveal'])
                <span class="text-white-50">· {{ __('the Shadow surfaces in round :n', ['n' => $view['nextReveal']]) }}</span>
            @endif
        </div>

        {{-- Phone: moves, map, the rest. Desktop: map on the left, moves and the rest on the right --}}
        <div class="sc-layout">
            {{-- Map --}}
            <div class="sc-layout__map">
                <div class="sc-map" :class="{ 'sc-map--fit': fit }" x-ref="map" x-init="$nextTick(() => center())"
                    data-focus="{{ json_encode($myStation ? CityMap::STATIONS[$myStation] : null) }}">
                    @include('games.shadow-chase.map', [
                        'view' => $view,
                        'names' => $names,
                        'targets' => $view['moves'],
                        'myStation' => $myStation,
                    ])
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                    <div class="sc-legend">
                        <span class="sc-legend__item sc-legend__item--taxi">{{ __('Taxi') }}</span>
                        <span class="sc-legend__item sc-legend__item--bus">{{ __('Bus') }}</span>
                        <span class="sc-legend__item sc-legend__item--metro">{{ __('Metro') }}</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-dark d-md-none" @click="fit = ! fit; if (! fit) $nextTick(() => center())">
                        <i class="bi" :class="fit ? 'bi-zoom-in' : 'bi-arrows-angle-contract'"></i>
                        <span x-text="fit ? @js(__('Zoom in')) : @js(__('Whole map'))"></span>
                    </button>
                </div>
            </div>

            {{-- Possible moves (my turn only) --}}
            @if ($view['myTurn'] || $errors->has('move'))
            <div class="sc-layout__turn">
                @if ($view['myTurn'])
                    <div class="sc-panel sc-panel--turn" x-ref="moves">
                        <div class="sc-panel__title">{{ __('Where to? You are on station :n', ['n' => $myStation]) }}</div>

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

                        <ul class="sc-moves">
                            @foreach ($view['moves'] as $station => $tickets)
                                <li class="sc-move" wire:key="sc-move-{{ $station }}"
                                    x-show="sel === null || sel === {{ $station }}" :class="{ 'sc-move--selected': sel === {{ $station }} }">
                                    <span class="sc-move__station">{{ $station }}</span>
                                    <span class="d-flex flex-wrap gap-1">
                                        @foreach ($tickets as $ticket)
                                            <button type="button" class="sc-ticket-btn sc-ticket-btn--{{ $ticket }}"
                                                @click="go({{ $station }}, '{{ $ticket }}')" wire:loading.attr="disabled" wire:target="travel"
                                                aria-label="{{ __('Go to station :n by :ticket', ['n' => $station, 'ticket' => ShadowChaseEngine::ticketLabel($ticket)]) }}">
                                                <i class="bi {{ ShadowChaseEngine::ticketIcon($ticket) }}" aria-hidden="true"></i>
                                                {{ ShadowChaseEngine::ticketLabel($ticket) }}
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
            <div class="sc-layout__side">
                @if ($view['role'])
                    <div class="sc-panel">
                        <div class="sc-panel__title">{{ __('Your tickets') }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($myTickets as $ticket => $count)
                                @include('games.shadow-chase.ticket', ['ticket' => $ticket, 'count' => $count])
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="sc-panel">
                    <div class="sc-panel__title">{{ __("The Shadow's moves") }}</div>
                    @include('games.shadow-chase.log', ['view' => $view])
                </div>

                <div class="sc-panel">
                    <div class="sc-panel__title">{{ __('Players') }}</div>
                    @include('games.shadow-chase.players', ['view' => $view, 'names' => $names])
                </div>
            </div>
        </div>
    </div>
</div>
