@use('App\Games\ShadowChase\CityMap')
{{--
    The city map, shared by the player board and the TV board.

    Expects:
      $view       ShadowChaseEngine::view() for the viewer (never the raw match state)
      $names      user id => gamertag
      $targets    (optional) station => tickets the viewer may use to get there. Targets are
                  clickable and set `sel` in the surrounding Alpine scope.
      $myStation  (optional) the viewer's own pawn, drawn highlighted
--}}
@php
    $targets ??= [];
    $myStation ??= null;
    $stations = CityMap::STATIONS;
    $colors = ['taxi' => '#e8b63e', 'bus' => '#22b3a6', 'metro' => '#e0457b'];

    $markers = [];
    foreach ($view['detectives'] as $d) {
        $markers[] = [
            'station' => $d['station'], 'kind' => 'detective', 'color' => $d['color'], 'label' => $d['number'],
            'active' => $view['phase'] === 'detectives' && ! $d['moved'], 'surfaced' => false,
            'title' => __('Detective :n: :name', ['n' => $d['number'], 'name' => $names[$d['player']] ?? '?']),
        ];
    }
    if ($view['shadow']['station'] !== null) {
        $markers[] = [
            'station' => $view['shadow']['station'], 'kind' => 'shadow', 'color' => $view['shadow']['color'], 'label' => "\u{F777}",
            'active' => $view['phase'] === 'shadow', 'surfaced' => $view['shadow']['surfaced'] && $view['winner'] === null,
            'title' => __('The Shadow: :name', ['name' => $names[$view['shadow']['player']] ?? '?']),
        ];
    }
@endphp
<svg class="sc-map__svg" viewBox="0 0 {{ CityMap::WIDTH }} {{ CityMap::HEIGHT }}" xmlns="http://www.w3.org/2000/svg"
    role="img" aria-label="{{ __('City map') }}" font-family="Helvetica, Arial, sans-serif">
    {{-- Ground, parks, river, bridges --}}
    <rect width="{{ CityMap::WIDTH }}" height="{{ CityMap::HEIGHT }}" fill="#15181b" />
    @foreach (CityMap::PARKS as [$x, $y, $w, $h])
        <rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="12" fill="#1c3826" />
        <circle cx="{{ $x + $w * .3 }}" cy="{{ $y + $h * .35 }}" r="7" fill="#25492f" />
        <circle cx="{{ $x + $w * .68 }}" cy="{{ $y + $h * .3 }}" r="5" fill="#25492f" />
        <circle cx="{{ $x + $w * .55 }}" cy="{{ $y + $h * .7 }}" r="8" fill="#25492f" />
    @endforeach
    <path d="{{ CityMap::RIVER }}" fill="none" stroke="#143650" stroke-width="44" stroke-linecap="round" stroke-linejoin="round" />
    <path d="{{ CityMap::RIVER }}" fill="none" stroke="#1b4767" stroke-width="30" stroke-linecap="round" stroke-linejoin="round" />
    @foreach (CityMap::BRIDGES as [$a, $b])
        <line x1="{{ $stations[$a][0] }}" y1="{{ $stations[$a][1] }}" x2="{{ $stations[$b][0] }}" y2="{{ $stations[$b][1] }}"
            stroke="#3a4149" stroke-width="14" />
    @endforeach

    {{-- Routes: bus under taxi, metro on top --}}
    <g fill="none" stroke-linecap="round">
        @foreach (CityMap::ROUTES as $route)
            @if ($route[2] === 'bus')
                <line x1="{{ $stations[$route[0]][0] }}" y1="{{ $stations[$route[0]][1] }}" x2="{{ $stations[$route[1]][0] }}" y2="{{ $stations[$route[1]][1] }}"
                    stroke="{{ $colors['bus'] }}" stroke-width="9" stroke-opacity=".45" />
            @endif
        @endforeach
        @foreach (CityMap::ROUTES as $route)
            @if ($route[2] === 'taxi')
                <line x1="{{ $stations[$route[0]][0] }}" y1="{{ $stations[$route[0]][1] }}" x2="{{ $stations[$route[1]][0] }}" y2="{{ $stations[$route[1]][1] }}"
                    stroke="{{ $colors['taxi'] }}" stroke-width="2.5" stroke-opacity=".75" />
            @endif
        @endforeach
        @foreach (CityMap::ROUTES as $route)
            @if ($route[2] === 'metro')
                <path d="{{ CityMap::routePath($route) }}" stroke="{{ $colors['metro'] }}" stroke-width="4" stroke-dasharray="12 8" />
            @endif
        @endforeach
    </g>

    {{-- Stations: rings show which transports stop there --}}
    <g>
        @foreach ($stations as $n => [$x, $y])
            @php($at = CityMap::transportsAt($n))
            @if (in_array('metro', $at, true))
                <circle cx="{{ $x }}" cy="{{ $y }}" r="21" fill="#15181b" stroke="{{ $colors['metro'] }}" stroke-width="3.5" />
            @endif
            @if (in_array('bus', $at, true))
                <circle cx="{{ $x }}" cy="{{ $y }}" r="17" fill="#15181b" stroke="{{ $colors['bus'] }}" stroke-width="3.5" />
            @endif
            <circle cx="{{ $x }}" cy="{{ $y }}" r="13" fill="#262b31" stroke="{{ $colors['taxi'] }}" stroke-width="2" />
            <text x="{{ $x }}" y="{{ $y }}" dy=".36em" text-anchor="middle" font-size="12" font-weight="700" fill="#f1f3f5">{{ $n }}</text>
        @endforeach
    </g>

    {{-- Where the viewer may go (their turn only) --}}
    @foreach ($targets as $station => $tickets)
        <circle class="sc-target" cx="{{ $stations[$station][0] }}" cy="{{ $stations[$station][1] }}" r="23"
            :class="{ 'sc-target--selected': sel === {{ $station }} }"
            @click="pick({{ $station }})" @keydown.enter="pick({{ $station }})"
            role="button" tabindex="0" aria-label="{{ __('Station :n', ['n' => $station]) }}" wire:key="sc-target-{{ $station }}" />
    @endforeach

    {{-- Pawns --}}
    @foreach ($markers as $marker)
        @php([$x, $y] = $stations[$marker['station']])
        <g class="sc-pawn sc-pawn--{{ $marker['kind'] }} @if ($marker['active']) sc-pawn--active @endif @if ($marker['surfaced']) sc-pawn--surfaced @endif @if ($marker['station'] === $myStation) sc-pawn--me @endif"
            transform="translate({{ $x }} {{ $y - 11 }})" wire:key="sc-pawn-{{ $marker['kind'] }}-{{ $loop->index }}">
            <title>{{ $marker['title'] }}</title>
            <circle class="sc-pawn__halo" cx="0" cy="11" r="25" fill="none" stroke="{{ $marker['color'] }}" stroke-width="3" />
            <path d="M0 0 L-9 -20 A13 13 0 1 1 9 -20 Z" fill="{{ $marker['kind'] === 'shadow' ? '#0d0d0f' : $marker['color'] }}"
                stroke="{{ $marker['kind'] === 'shadow' ? $marker['color'] : '#ffffff' }}" stroke-width="2.5" />
            <text x="0" y="-29.4" dy=".36em" text-anchor="middle" font-size="13" font-weight="700"
                @if ($marker['kind'] === 'shadow') font-family="bootstrap-icons" fill="{{ $marker['color'] }}" @else fill="#111111" @endif>{{ $marker['label'] }}</text>
        </g>
    @endforeach
</svg>
