@use('App\Games\HuntForJack\CityMap')
@use('App\Http\Controllers\HuntForJackMapController')
{{--
    The board, shared by the player board and the TV board: the artwork (a cached image, see
    HuntForJackMapController) with the live pawns and move targets drawn on top of it.

    Expects:
      $view       HuntForJackEngine::view() for the viewer (never the raw match state)
      $names      user id => gamertag
      $targets    (optional) station => tickets the viewer may use to get there. Targets are
                  clickable and call pick(station) in the surrounding Alpine scope.
      $myStation  (optional) the viewer's own pawn, drawn highlighted
--}}
@php
    $targets ??= [];
    $myStation ??= null;
    $stations = CityMap::STATIONS;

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
    $alt = __('Map of London, 1888');
@endphp
<div class="hfj-map__stage">
    <img class="hfj-map__base" src="{{ route('hunt-for-jack.map', ['v' => HuntForJackMapController::version()]) }}"
        width="{{ CityMap::WIDTH }}" height="{{ CityMap::HEIGHT }}" alt="{{ $alt }}" draggable="false">

    <svg class="hfj-map__svg" viewBox="0 0 {{ CityMap::WIDTH }} {{ CityMap::HEIGHT }}" xmlns="http://www.w3.org/2000/svg"
        font-family="Helvetica, Arial, sans-serif" aria-hidden="{{ $targets ? 'false' : 'true' }}">
        {{-- Where the viewer may go (their turn only) --}}
        @foreach ($targets as $station => $tickets)
            <circle class="hfj-target" cx="{{ $stations[$station][0] }}" cy="{{ $stations[$station][1] }}" r="24"
                :class="{ 'hfj-target--selected': sel === {{ $station }} }"
                @click="pick({{ $station }})" @keydown.enter="pick({{ $station }})"
                role="button" tabindex="0" aria-label="{{ __('Station :n', ['n' => $station]) }}" wire:key="hfj-target-{{ $station }}" />
        @endforeach

        {{-- Pawns --}}
        @foreach ($markers as $marker)
            @php([$x, $y] = $stations[$marker['station']])
            <g class="hfj-pawn hfj-pawn--{{ $marker['kind'] }} @if ($marker['active']) hfj-pawn--active @endif @if ($marker['surfaced']) hfj-pawn--surfaced @endif @if ($marker['station'] === $myStation) hfj-pawn--me @endif"
                transform="translate({{ $x }} {{ $y - 11 }})" wire:key="hfj-pawn-{{ $marker['kind'] }}-{{ $loop->index }}">
                <title>{{ $marker['title'] }}</title>
                <circle class="hfj-pawn__halo" cx="0" cy="11" r="26" fill="none" stroke="{{ $marker['color'] }}" stroke-width="4" />
                <path d="M0 0 L-10 -22 A14.5 14.5 0 1 1 10 -22 Z" fill="{{ $marker['kind'] === 'shadow' ? '#0d0d0f' : $marker['color'] }}"
                    stroke="{{ $marker['kind'] === 'shadow' ? $marker['color'] : '#ffffff' }}" stroke-width="2.6" />
                <text x="0" y="-32.5" dy=".36em" text-anchor="middle" font-size="14" font-weight="700"
                    @if ($marker['kind'] === 'shadow') font-family="bootstrap-icons" fill="{{ $marker['color'] }}" @else fill="#ffffff" @endif>{{ $marker['label'] }}</text>
            </g>
        @endforeach
    </svg>
</div>
