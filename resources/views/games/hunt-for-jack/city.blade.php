@use('App\Games\HuntForJack\CityMap')
@use('App\Games\HuntForJack\CityMapArt')
{{--
    The board artwork: London, 1888, as an engraved plan on old, worn paper. A standalone SVG
    served (and cached) as an image by HuntForJackMapController; the live pawns and
    targets are drawn on top of it by games/hunt-for-jack/map.blade.php.

    Layers, bottom to top: paper (tone, stains) → the engraved map → wear (faded ink, foxing,
    darkened edges, coffee rings) → stations (kept crisp for play) → folds, scratches, grain.
    Everything sits on a sheet with frayed edges and a dog-eared corner.
--}}
@php
    $W = CityMap::WIDTH;
    $H = CityMap::HEIGHT;
    $S = CityMap::STATIONS;
    $ink = '#3b2a1a';
    $paper = '#e6d3a8';
    $cream = '#f4e8cb';
    $card = '#ecdcb4';
    $stone = '#dcc89c';
    $water = '#a3b9b6';
    $c = ['taxi' => '#b5802a', 'bus' => '#3f7d4e', 'metro' => '#a8323a', 'boat' => '#24527a'];
    $piers = CityMapArt::PIER_NAMES;
    $underground = CityMapArt::UNDERGROUND_NAMES;
    $folds = ['x' => [round($W / 3), round($W * 2 / 3)], 'y' => [round($H / 2)]];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {{ $W }} {{ $H }}" width="{{ $W }}" height="{{ $H }}"
    font-family="Georgia, 'Times New Roman', serif">
    <title>London, 1888</title>
    <defs>
        {{-- Paper --}}
        <filter id="paper-tone" x="0" y="0" width="100%" height="100%">
            <feTurbulence type="fractalNoise" baseFrequency=".0024 .0032" numOctaves="4" seed="21" />
            <feColorMatrix type="matrix" values="0 0 0 0 .42  0 0 0 0 .28  0 0 0 0 .12  1 0 0 0 -.4" />
        </filter>
        <filter id="paper-stains" x="0" y="0" width="100%" height="100%">
            <feTurbulence type="fractalNoise" baseFrequency=".006" numOctaves="3" seed="11" />
            <feColorMatrix type="matrix" values="0 0 0 0 .5  0 0 0 0 .32  0 0 0 0 .12  0 0 0 .9 -.3" />
        </filter>
        <filter id="paper-grain" x="0" y="0" width="100%" height="100%">
            <feTurbulence type="fractalNoise" baseFrequency=".8" numOctaves="3" seed="7" />
            <feColorMatrix type="matrix" values="0 0 0 0 .35  0 0 0 0 .25  0 0 0 0 .12  0 0 0 .22 0" />
        </filter>

        {{-- Age and wear --}}
        <filter id="ink-wear" x="0" y="0" width="100%" height="100%">
            <feTurbulence type="fractalNoise" baseFrequency=".011" numOctaves="4" seed="33" />
            <feColorMatrix type="matrix" values="0 0 0 0 .91  0 0 0 0 .84  0 0 0 0 .67  2.4 0 0 0 -1.42" />
        </filter>
        {{-- Foxing: small rust-brown age spots, a few larger ones --}}
        <filter id="foxing" x="0" y="0" width="100%" height="100%">
            <feTurbulence type="fractalNoise" baseFrequency=".07" numOctaves="3" seed="5" />
            <feColorMatrix type="matrix" values="0 0 0 0 .5  0 0 0 0 .3  0 0 0 0 .1  18 0 0 0 -13.1" />
        </filter>
        <filter id="foxing-large" x="0" y="0" width="100%" height="100%">
            <feTurbulence type="fractalNoise" baseFrequency=".018" numOctaves="2" seed="27" />
            <feColorMatrix type="matrix" values="0 0 0 0 .48  0 0 0 0 .3  0 0 0 0 .1  12 0 0 0 -8.9" />
        </filter>
        <filter id="specks" x="0" y="0" width="100%" height="100%">
            <feTurbulence type="fractalNoise" baseFrequency=".32" numOctaves="1" seed="8" />
            <feColorMatrix type="matrix" values="0 0 0 0 .25  0 0 0 0 .17  0 0 0 0 .08  22 0 0 0 -15.6" />
        </filter>
        <filter id="edge-burn" x="-10%" y="-10%" width="120%" height="120%">
            <feTurbulence type="fractalNoise" baseFrequency=".018" numOctaves="3" seed="9" result="noise" />
            <feDisplacementMap in="SourceGraphic" in2="noise" scale="70" xChannelSelector="R" yChannelSelector="G" result="ragged" />
            <feGaussianBlur in="ragged" stdDeviation="12" />
        </filter>
        <filter id="wobble" x="-20%" y="-20%" width="140%" height="140%">
            <feTurbulence type="fractalNoise" baseFrequency=".04" numOctaves="2" seed="13" result="noise" />
            <feDisplacementMap in="SourceGraphic" in2="noise" scale="9" xChannelSelector="R" yChannelSelector="G" result="d" />
            <feGaussianBlur in="d" stdDeviation="1.1" />
        </filter>
        <filter id="wobble-big" x="-30%" y="-30%" width="160%" height="160%">
            <feTurbulence type="fractalNoise" baseFrequency=".013" numOctaves="3" seed="17" result="noise" />
            <feDisplacementMap in="SourceGraphic" in2="noise" scale="55" xChannelSelector="R" yChannelSelector="G" result="d" />
            <feGaussianBlur in="d" stdDeviation="2" />
        </filter>
        <filter id="soft"><feGaussianBlur stdDeviation="2.5" /></filter>
        <filter id="torn" x="-3%" y="-3%" width="106%" height="106%">
            <feTurbulence type="fractalNoise" baseFrequency=".07" numOctaves="3" seed="4" result="noise" />
            <feDisplacementMap in="SourceGraphic" in2="noise" scale="12" xChannelSelector="R" yChannelSelector="G" />
        </filter>
        <radialGradient id="coffee">
            <stop offset="72%" stop-color="#7a5524" stop-opacity="0" />
            <stop offset="95%" stop-color="#7a5524" stop-opacity=".22" />
            <stop offset="100%" stop-color="#7a5524" stop-opacity="0" />
        </radialGradient>
        <radialGradient id="water-stain">
            <stop offset="0%" stop-color="#f6ead0" stop-opacity=".35" />
            <stop offset="80%" stop-color="#e8d6aa" stop-opacity=".15" />
            <stop offset="94%" stop-color="#6b4a1f" stop-opacity=".32" />
            <stop offset="100%" stop-color="#6b4a1f" stop-opacity="0" />
        </radialGradient>
        <radialGradient id="rubbed">
            <stop offset="0%" stop-color="#f7ecd2" stop-opacity=".55" />
            <stop offset="100%" stop-color="#f7ecd2" stop-opacity="0" />
        </radialGradient>
        <radialGradient id="vignette" cx="50%" cy="50%" r="72%">
            <stop offset="58%" stop-color="#5a3d1c" stop-opacity="0" />
            <stop offset="100%" stop-color="#4a3013" stop-opacity=".55" />
        </radialGradient>
        <linearGradient id="dog-ear" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#e2cda0" />
            <stop offset="100%" stop-color="#b89a68" />
        </linearGradient>

        {{-- The sheet: frayed edges, a chip off the top-left corner, the bottom-right corner folded over --}}
        <mask id="sheet" maskUnits="userSpaceOnUse" x="0" y="0" width="{{ $W }}" height="{{ $H }}">
            <rect x="5" y="5" width="{{ $W - 10 }}" height="{{ $H - 10 }}" fill="#fff" filter="url(#torn)" />
            <path d="M0 0 H48 L33 8 L16 6 L6 22 L0 32 Z" fill="#000" filter="url(#torn)" />
            <path d="M{{ $W - 62 }} {{ $H }} L{{ $W }} {{ $H - 62 }} V{{ $H }} Z" fill="#000" />
        </mask>

        {{-- Map patterns --}}
        <pattern id="built" width="7" height="7" patternUnits="userSpaceOnUse" patternTransform="rotate(38)">
            <line x1="0" y1="0" x2="0" y2="7" stroke="#a88c5a" stroke-width="1.1" />
        </pattern>
        <pattern id="waves" width="28" height="12" patternUnits="userSpaceOnUse">
            <path d="M0 6 q7 -5 14 0 t14 0" fill="none" stroke="#5f7f85" stroke-width=".9" opacity=".55" />
        </pattern>
        <pattern id="trees" width="18" height="18" patternUnits="userSpaceOnUse">
            <circle cx="4" cy="5" r="2.8" fill="#7d8a4c" /><circle cx="13" cy="13" r="2.4" fill="#7d8a4c" /><circle cx="13.5" cy="3.5" r="1.5" fill="#7d8a4c" />
            <circle cx="5" cy="14" r="1.3" fill="#7d8a4c" />
        </pattern>
        <clipPath id="river-clip"><path d="{{ CityMapArt::RIVER }}" /></clipPath>
    </defs>

    <g mask="url(#sheet)">
        {{-- Paper: yellowed, uneven, stained, built-up streets of houses --}}
        <rect width="100%" height="100%" fill="{{ $paper }}" />
        <rect width="100%" height="100%" filter="url(#paper-tone)" />
        <rect width="100%" height="100%" fill="url(#built)" opacity=".55" />
        <rect width="100%" height="100%" filter="url(#paper-stains)" />
        <ellipse cx="300" cy="265" rx="175" ry="125" fill="url(#water-stain)" filter="url(#wobble-big)" />
        <ellipse cx="1290" cy="1000" rx="140" ry="95" fill="url(#water-stain)" filter="url(#wobble-big)" opacity=".8" />

        {{-- Parks --}}
        @foreach (CityMapArt::PARKS as [$name, $d, $lx, $ly])
            <path d="{{ $d }}" fill="#c4c793" stroke="{{ $ink }}" stroke-width=".9" />
            <path d="{{ $d }}" fill="url(#trees)" />
            <text x="{{ $lx }}" y="{{ $ly }}" text-anchor="middle" font-size="10" font-style="italic" fill="#4d5530"
                stroke="#c4c793" stroke-width="3" paint-order="stroke">{{ $name }}</text>
        @endforeach

        {{-- The Thames and the docks, joined by entrance channels with lock gates.
             Channel banks go first, the channel water last, so it flows into both without a seam. --}}
        @foreach (CityMapArt::DOCK_CHANNELS as [$x1, $y1, $x2, $y2])
            <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}" stroke="{{ $ink }}" stroke-width="15" />
        @endforeach
        @foreach (CityMapArt::DOCKS as [$name, $d, $lx, $ly])
            <path d="{{ $d }}" fill="{{ $water }}" stroke="{{ $ink }}" stroke-width="1.2" />
            <path d="{{ $d }}" fill="url(#waves)" />
        @endforeach
        <path d="{{ CityMapArt::RIVER }}" fill="{{ $water }}" stroke="#4f6e73" stroke-width="1.6" />
        <path d="{{ CityMapArt::RIVER }}" fill="url(#waves)" />
        @foreach (CityMapArt::DOCK_CHANNELS as [$x1, $y1, $x2, $y2])
            @php
                $len = hypot($x2 - $x1, $y2 - $y1);
                [$nx, $ny] = [-($y2 - $y1) / $len * 7.5, ($x2 - $x1) / $len * 7.5];
            @endphp
            <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}" stroke="{{ $water }}" stroke-width="12" />
            @foreach ([.42, .62] as $t)
                @php([$gx, $gy] = [$x1 + ($x2 - $x1) * $t, $y1 + ($y2 - $y1) * $t])
                <line x1="{{ round($gx - $nx, 1) }}" y1="{{ round($gy - $ny, 1) }}" x2="{{ round($gx + $nx, 1) }}" y2="{{ round($gy + $ny, 1) }}"
                    stroke="{{ $ink }}" stroke-width="2" />
            @endforeach
        @endforeach
        <path id="thames" d="{{ CityMapArt::RIVER_LINE }}" fill="none" />
        @foreach (['7%', '44%', '79%'] as $offset)
            <text font-size="15" font-style="italic" letter-spacing="9" fill="#3e5a60" opacity=".8">
                <textPath href="#thames" startOffset="{{ $offset }}" dominant-baseline="middle">RIVER THAMES</textPath>
            </text>
        @endforeach
        @foreach (CityMapArt::DOCKS as [$name, $d, $lx, $ly])
            <text x="{{ $lx }}" y="{{ $ly }}" text-anchor="middle" font-size="9" font-style="italic" fill="{{ $ink }}"
                stroke="{{ $paper }}" stroke-width="3" paint-order="stroke">{{ $name }}</text>
        @endforeach

        {{-- Ships --}}
        @foreach (CityMapArt::SHIPS as [$x, $y, $angle, $kind])
            <g transform="translate({{ $x }} {{ $y }}) rotate({{ $angle }})" stroke="{{ $ink }}" stroke-width=".9" stroke-linejoin="round">
                <path d="M-11 0 L11 0 L8 4 L-8 4 Z" fill="#6b4f33" />
                @if ($kind === 'steamer')
                    <rect x="-5" y="-4" width="10" height="4" fill="{{ $stone }}" />
                    <rect x="-1.5" y="-9" width="3" height="5" fill="{{ $ink }}" />
                @else
                    <path d="M-1 0 V-15 M5 0 V-11" fill="none" />
                    <path d="M-1 -14 L-9 -2 H-1 Z M5 -10 L11 -2 H5 Z" fill="{{ $cream }}" />
                @endif
            </g>
        @endforeach

        {{-- Bridges: stone decks over the water (clipped to the river), with piers --}}
        <g clip-path="url(#river-clip)">
            @foreach (CityMapArt::BRIDGES as [$name, $a, $b, $mx, $my])
                <line x1="{{ $S[$a][0] }}" y1="{{ $S[$a][1] }}" x2="{{ $S[$b][0] }}" y2="{{ $S[$b][1] }}" stroke="{{ $ink }}" stroke-width="26" />
                <line x1="{{ $S[$a][0] }}" y1="{{ $S[$a][1] }}" x2="{{ $S[$b][0] }}" y2="{{ $S[$b][1] }}" stroke="#cfbd92" stroke-width="22" />
                <line x1="{{ $S[$a][0] }}" y1="{{ $S[$a][1] }}" x2="{{ $S[$b][0] }}" y2="{{ $S[$b][1] }}" stroke="{{ $ink }}" stroke-width="26" stroke-dasharray="2 12" opacity=".55" />
            @endforeach
        </g>

        {{-- Streets: every cab route is a street, omnibus routes are the main roads --}}
        <g fill="none" stroke-linecap="round" stroke-linejoin="round">
            <path d="{{ CityMap::pathFor('taxi') }}" stroke="#6d5638" stroke-width="12.5" />
            <path d="{{ CityMap::pathFor('bus') }}" stroke="#6d5638" stroke-width="18" />
            <path d="{{ CityMap::pathFor('taxi') }}" stroke="#efe3c6" stroke-width="9.5" />
            <path d="{{ CityMap::pathFor('bus') }}" stroke="#e6cc85" stroke-width="14.5" />
        </g>

        {{-- Bridge names --}}
        @foreach (CityMapArt::BRIDGES as [$name, $a, $b, $mx, $my])
            <text x="{{ $mx + 14 }}" y="{{ $my - 10 }}" font-size="9" font-style="italic" fill="{{ $ink }}"
                stroke="{{ $water }}" stroke-width="3" paint-order="stroke">{{ $name }}</text>
        @endforeach

        {{-- Street names --}}
        @foreach (CityMapArt::STREETS as $i => [$name, $d])
            <path id="street-{{ $i }}" d="{{ $d }}" fill="none" />
            <text font-size="8.5" font-style="italic" letter-spacing="1.6" fill="#5e4a2f" stroke="{{ $paper }}" stroke-width="2.6" paint-order="stroke">
                <textPath href="#street-{{ $i }}" startOffset="50%" text-anchor="middle" dominant-baseline="middle">{{ $name }}</textPath>
            </text>
        @endforeach

        {{-- Districts --}}
        @foreach (CityMapArt::DISTRICTS as [$name, $x, $y, $size])
            <text x="{{ $x }}" y="{{ $y }}" text-anchor="middle" font-size="{{ $size }}" letter-spacing="{{ $size * .35 }}" fill="#5b4329" opacity=".5">{{ $name }}</text>
        @endforeach

        {{-- Landmarks --}}
        @foreach (CityMapArt::LANDMARKS as $landmark)
            @php([$x, $y, $icon, $label] = $landmark)
            <g transform="translate({{ $x }} {{ $y }})" fill="{{ $stone }}" stroke="{{ $ink }}" stroke-width="1.2" stroke-linejoin="round">
                @include('games.hunt-for-jack.landmark', ['icon' => $icon, 'ink' => $ink, 'cream' => $cream])
                <text x="0" y="{{ $landmark[4] ?? ($icon === 'towerbridge' ? 30 : 28) }}" text-anchor="middle" font-size="9.5" font-style="italic" fill="{{ $ink }}" stroke="{{ $paper }}"
                    stroke-width="3" paint-order="stroke">{{ $label }}</text>
            </g>
        @endforeach

        {{-- What the players travel on --}}
        <g fill="none" stroke-linecap="round">
            <path d="{{ CityMap::pathFor('taxi') }}" stroke="{{ $c['taxi'] }}" stroke-width="2" opacity=".9" />
            <path d="{{ CityMap::pathFor('bus') }}" stroke="{{ $c['bus'] }}" stroke-width="4.5" />
            @foreach (CityMap::ROUTES as $route)
                @if ($route[2] === 'metro')
                    <path d="{{ CityMap::routePath($route) }}" stroke="{{ $paper }}" stroke-width="7" opacity=".7" />
                    <path d="{{ CityMap::routePath($route) }}" stroke="{{ $c['metro'] }}" stroke-width="4" stroke-dasharray="11 6" />
                @elseif ($route[2] === 'boat')
                    <path d="{{ CityMap::routePath($route) }}" stroke="{{ $c['boat'] }}" stroke-width="2.6" stroke-dasharray="1 6" />
                @endif
            @endforeach
        </g>

        {{-- Compass rose --}}
        @php([$cx1, $cy1, $cx2, $cy2] = CityMapArt::COMPASS)
        <g transform="translate({{ ($cx1 + $cx2) / 2 }} {{ ($cy1 + $cy2) / 2 + 4 }})" stroke="{{ $ink }}" stroke-width="1">
            <circle r="40" fill="{{ $card }}" stroke-width="1.4" />
            <circle r="33" fill="none" stroke-width=".6" />
            @foreach ([45, 135, 225, 315] as $angle)
                <g transform="rotate({{ $angle }})"><path d="M0 -26 L4 -4 L0 0 Z" fill="{{ $ink }}" /><path d="M0 -26 L-4 -4 L0 0 Z" fill="{{ $card }}" /></g>
            @endforeach
            @foreach ([0, 90, 180, 270] as $angle)
                <g transform="rotate({{ $angle }})"><path d="M0 -38 L6 -6 L0 0 Z" fill="{{ $ink }}" /><path d="M0 -38 L-6 -6 L0 0 Z" fill="{{ $card }}" /></g>
            @endforeach
            <circle r="3" fill="{{ $c['metro'] }}" />
            <text y="-43" text-anchor="middle" font-size="12" font-weight="bold" fill="{{ $ink }}" stroke="none">N</text>
        </g>

        {{-- Title cartouche with scale --}}
        @php([$tx1, $ty1, $tx2, $ty2] = CityMapArt::CARTOUCHE)
        @php($tcx = ($tx1 + $tx2) / 2)
        <g>
            <rect x="{{ $tx1 + 6 }}" y="{{ $ty1 + 6 }}" width="{{ $tx2 - $tx1 - 12 }}" height="{{ $ty2 - $ty1 - 12 }}" fill="{{ $card }}" stroke="{{ $ink }}" stroke-width="2.2" />
            <rect x="{{ $tx1 + 12 }}" y="{{ $ty1 + 12 }}" width="{{ $tx2 - $tx1 - 24 }}" height="{{ $ty2 - $ty1 - 24 }}" fill="none" stroke="{{ $ink }}" stroke-width=".8" />
            @foreach ([[$tx1 + 12, $ty1 + 12], [$tx2 - 12, $ty1 + 12], [$tx1 + 12, $ty2 - 12], [$tx2 - 12, $ty2 - 12]] as [$ox, $oy])
                <circle cx="{{ $ox }}" cy="{{ $oy }}" r="4" fill="{{ $ink }}" />
            @endforeach
            <text x="{{ $tcx }}" y="{{ $ty1 + 52 }}" text-anchor="middle" font-size="38" letter-spacing="7" fill="{{ $ink }}">LONDON</text>
            <text x="{{ $tcx }}" y="{{ $ty1 + 72 }}" text-anchor="middle" font-size="12.5" letter-spacing="4" fill="{{ $ink }}">MDCCCLXXXVIII</text>
            <text x="{{ $tcx }}" y="{{ $ty1 + 90 }}" text-anchor="middle" font-size="10" font-style="italic" fill="{{ $ink }}">A Plan of the Metropolis for the Use of Detectives</text>
            @foreach (range(0, 3) as $i)
                <rect x="{{ $tcx - 60 + $i * 30 }}" y="{{ $ty1 + 102 }}" width="30" height="5" fill="{{ $i % 2 ? $card : $ink }}" stroke="{{ $ink }}" stroke-width=".8" />
            @endforeach
            <text x="{{ $tcx - 60 }}" y="{{ $ty1 + 120 }}" text-anchor="middle" font-size="8.5" fill="{{ $ink }}">0</text>
            <text x="{{ $tcx }}" y="{{ $ty1 + 120 }}" text-anchor="middle" font-size="8.5" fill="{{ $ink }}">¼</text>
            <text x="{{ $tcx + 60 }}" y="{{ $ty1 + 120 }}" text-anchor="middle" font-size="8.5" fill="{{ $ink }}">½ mile</text>
        </g>

        {{-- Frame with reference squares --}}
        <rect x="3" y="3" width="{{ $W - 6 }}" height="{{ $H - 6 }}" fill="none" stroke="{{ $ink }}" stroke-width="4" />
        <rect x="22" y="22" width="{{ $W - 44 }}" height="{{ $H - 44 }}" fill="none" stroke="{{ $ink }}" stroke-width="1.2" />
        <g font-size="10" fill="{{ $ink }}" text-anchor="middle">
            @foreach (range(0, 15) as $i)
                <text x="{{ 50 + $i * 100 }}" y="16.5">{{ chr(65 + $i) }}</text>
                <text x="{{ 50 + $i * 100 }}" y="{{ $H - 8.5 }}">{{ chr(65 + $i) }}</text>
                @if ($i > 0)
                    <path d="M{{ $i * 100 }} 3 V22 M{{ $i * 100 }} {{ $H - 22 }} V{{ $H - 3 }}" stroke="{{ $ink }}" stroke-width="1" />
                @endif
            @endforeach
            @foreach (range(0, 10) as $i)
                <text x="12.5" y="{{ 54 + $i * 100 }}">{{ $i + 1 }}</text>
                <text x="{{ $W - 12.5 }}" y="{{ 54 + $i * 100 }}">{{ $i + 1 }}</text>
                @if ($i > 0)
                    <path d="M3 {{ $i * 100 }} H22 M{{ $W - 22 }} {{ $i * 100 }} H{{ $W - 3 }}" stroke="{{ $ink }}" stroke-width="1" />
                @endif
            @endforeach
        </g>

        {{-- Wear: ink rubbed thin in patches, foxing, darkened and scorched edges --}}
        <rect width="100%" height="100%" filter="url(#ink-wear)" />
        <rect width="100%" height="100%" filter="url(#foxing-large)" opacity=".35" />
        <rect width="100%" height="100%" filter="url(#foxing)" opacity=".55" />
        <rect width="100%" height="100%" fill="url(#vignette)" />
        <rect x="0" y="0" width="{{ $W }}" height="{{ $H }}" fill="none" stroke="#3d260e" stroke-width="90" opacity=".6" filter="url(#edge-burn)" />

        {{-- Coffee rings: somebody put their cup down on it, twice --}}
        <g filter="url(#wobble)" opacity=".85">
            <circle cx="1395" cy="250" r="56" fill="url(#coffee)" />
            <circle cx="1395" cy="250" r="56" fill="none" stroke="#6e4a1e" stroke-width="2.4" stroke-opacity=".38" stroke-dasharray="140 18 60 9" />
            <circle cx="1418" cy="268" r="55" fill="none" stroke="#6e4a1e" stroke-width="1.6" stroke-opacity=".25" stroke-dasharray="90 40 120 30" />
            <circle cx="640" cy="1015" r="48" fill="url(#coffee)" />
            <circle cx="640" cy="1015" r="48" fill="none" stroke="#6e4a1e" stroke-width="2" stroke-opacity=".3" stroke-dasharray="110 25 70 12" />
        </g>

        {{-- Stations (kept crisp: this is what you play on) --}}
        @foreach ($S as $n => [$x, $y])
            @php($at = CityMap::transportsAt($n))
            <g>
                @if (in_array('metro', $at, true))
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="20.5" fill="{{ $cream }}" stroke="{{ $c['metro'] }}" stroke-width="3.4" />
                @endif
                @if (in_array('bus', $at, true))
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="16.5" fill="{{ $cream }}" stroke="{{ $c['bus'] }}" stroke-width="3.4" />
                @endif
                <circle cx="{{ $x }}" cy="{{ $y }}" r="12.5" fill="{{ $cream }}" stroke="{{ $ink }}" stroke-width="1.8" />
                <text x="{{ $x }}" y="{{ $y }}" dy=".35em" text-anchor="middle" font-size="{{ $n >= 100 ? 11 : 12.5 }}" font-weight="bold" fill="#2a1c10">{{ $n }}</text>
                @if (isset($piers[$n]))
                    <g transform="translate({{ $x + 13 }} {{ $y + 13 }})">
                        <circle r="6.5" fill="{{ $c['boat'] }}" stroke="{{ $cream }}" stroke-width="1.2" />
                        <path d="M0 -3.6 V3.4 M-3.2 1 Q0 5 3.2 1 M-2 -1.6 H2" fill="none" stroke="#fff" stroke-width="1.1" stroke-linecap="round" />
                    </g>
                @endif
            </g>
        @endforeach

        {{-- Underground station names --}}
        @foreach ($underground as $n => $name)
            <text x="{{ $S[$n][0] }}" y="{{ $S[$n][1] - 25 }}" text-anchor="middle" font-size="9" font-style="italic" font-weight="bold" fill="{{ $c['metro'] }}"
                stroke="{{ $paper }}" stroke-width="3" paint-order="stroke">{{ $name }}</text>
        @endforeach

        {{-- Folds: the plan was kept folded in six; the creases are rubbed pale where they cross --}}
        <g fill="none">
            @foreach ($folds['x'] as $x)
                <line x1="{{ $x + 2 }}" y1="0" x2="{{ $x + 2 }}" y2="{{ $H }}" stroke="#4a3013" stroke-width="7" opacity=".16" filter="url(#soft)" />
                <line x1="{{ $x }}" y1="0" x2="{{ $x }}" y2="{{ $H }}" stroke="#fbf1d8" stroke-width="2" opacity=".5" />
            @endforeach
            @foreach ($folds['y'] as $y)
                <line x1="0" y1="{{ $y + 2 }}" x2="{{ $W }}" y2="{{ $y + 2 }}" stroke="#4a3013" stroke-width="7" opacity=".16" filter="url(#soft)" />
                <line x1="0" y1="{{ $y }}" x2="{{ $W }}" y2="{{ $y }}" stroke="#fbf1d8" stroke-width="2" opacity=".5" />
            @endforeach
            @foreach ($folds['x'] as $x)
                @foreach ($folds['y'] as $y)
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="46" fill="url(#rubbed)" />
                @endforeach
            @endforeach
        </g>

        {{-- Scratches --}}
        <g fill="none" stroke-linecap="round">
            @foreach (['M180 380 q120 -40 260 8', 'M960 130 q60 90 38 210', 'M1205 865 q110 32 230 -18', 'M705 985 q-42 -72 28 -150', 'M90 640 q70 25 150 5', 'M1440 520 q30 60 -10 120'] as $d)
                <path d="{{ $d }}" stroke="#4a3013" stroke-width="1.2" opacity=".12" transform="translate(1 1)" />
                <path d="{{ $d }}" stroke="#fbf1d8" stroke-width="1" opacity=".45" />
            @endforeach
        </g>

        <rect width="100%" height="100%" filter="url(#specks)" />
        <rect width="100%" height="100%" filter="url(#paper-grain)" />
    </g>

    {{-- The dog-eared corner: the folded-back flap and its shadow --}}
    <path d="M{{ $W - 62 }} {{ $H }} L{{ $W }} {{ $H - 62 }} L{{ $W - 62 }} {{ $H - 62 }} Z" fill="#2a1a0a" opacity=".35" filter="url(#soft)" transform="translate(-3 -3)" />
    <path d="M{{ $W - 62 }} {{ $H }} L{{ $W }} {{ $H - 62 }} L{{ $W - 62 }} {{ $H - 62 }} Z" fill="url(#dog-ear)" stroke="#6d5638" stroke-width=".8" />
    <path d="M{{ $W - 62 }} {{ $H - 62 }} L{{ $W - 40 }} {{ $H - 52 }}" stroke="#fbf1d8" stroke-width="1" opacity=".5" />
</svg>
