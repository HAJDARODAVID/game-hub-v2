{{--
    One landmark drawn as a small engraving, centred on (0, 0), about 60 × 50.
    Expects $icon, $ink, $cream; fill and stroke come from the surrounding group.
--}}
@switch($icon)
    @case('parliament')
        <rect x="-30" y="-4" width="58" height="18" />
        <path d="M-24 0v10M-18 0v10M-12 0v10M-6 0v10M0 0v10M6 0v10M12 0v10M18 0v10" fill="none" stroke-width=".7" />
        <path d="M-30 -4v-3h3v3h3v-3h3v3h3v-3h3v3h3v-3h3v3h3v-3h3v3h3v-3h3v3h3v-3h3v3h3v-3h3v3h3v-3h3v3h3v-3h3v3" fill="none" stroke-width=".8" />
        <rect x="-39" y="-30" width="11" height="44" />
        <path d="M-39 -30l1.8 -4 1.8 4 1.8 -4 1.8 4 1.8 -4 1.8 4" fill="none" />
        <path d="M-36 -24v6M-31 -24v6M-36 -12v6M-31 -12v6" fill="none" stroke-width=".7" />
        <rect x="26" y="-34" width="8" height="48" />
        <circle cx="30" cy="-25" r="3" fill="{{ $cream }}" />
        <path d="M25 -34 L30 -45 L35 -34 Z" />
        <path d="M30 -45v-4" fill="none" />
        <path d="M-3 -4 L0 -17 L3 -4 Z" />
        @break

    @case('abbey')
        <rect x="-16" y="-2" width="32" height="16" />
        <path d="M-7 -2 L0 -11 L7 -2" />
        <rect x="-17" y="-25" width="9" height="39" />
        <rect x="8" y="-25" width="9" height="39" />
        <path d="M-17 -25l1.5 -5 1.5 5 1.5 -5 1.5 5 1.5 -5 1.5 5M8 -25l1.5 -5 1.5 5 1.5 -5 1.5 5 1.5 -5 1.5 5" fill="none" />
        <circle cx="0" cy="-5" r="3.4" fill="{{ $cream }}" />
        <path d="M-4 14v-8a4 4 0 0 1 8 0v8" fill="{{ $ink }}" />
        <path d="M-14 -18v8M-11 -18v8M10 -18v8M13 -18v8" fill="none" stroke-width=".7" />
        @break

    @case('stpauls')
        <rect x="-28" y="2" width="56" height="14" />
        <path d="M-22 5v11M-16 5v11M-10 5v11M10 5v11M16 5v11M22 5v11" fill="none" stroke-width=".8" />
        <path d="M-8 2 L0 -4 L8 2" />
        <rect x="-28" y="-10" width="9" height="12" />
        <path d="M-28 -10 L-23.5 -19 L-19 -10 Z" />
        <rect x="19" y="-10" width="9" height="12" />
        <path d="M19 -10 L23.5 -19 L28 -10 Z" />
        <rect x="-12" y="-10" width="24" height="12" />
        <path d="M-8 -10v12M-4 -10v12M0 -10v12M4 -10v12M8 -10v12" fill="none" stroke-width=".6" />
        <path d="M-14 -10 A14 14 0 0 1 14 -10 Z" />
        <path d="M-7 -10 Q-6 -20 0 -24 M7 -10 Q6 -20 0 -24" fill="none" stroke-width=".7" />
        <rect x="-2.5" y="-31" width="5" height="7" />
        <path d="M0 -31v-6M-2.5 -34.5h5" fill="none" />
        @break

    @case('tower')
        <rect x="-27" y="2" width="54" height="12" />
        <path d="M-27 2v-3h4.5v3h4.5v-3h4.5v3h4.5v-3h4.5v3h4.5v-3h4.5v3h4.5v-3h4.5v3h4.5v-3h4.5v3h4.5v-3h4.5v3" fill="none" stroke-width=".8" />
        <rect x="-14" y="-18" width="28" height="20" />
        <path d="M-8 -12v4M-2 -12v4M4 -12v4M10 -12v4M-8 -4v4M4 -4v4" fill="none" stroke-width="1.4" />
        <rect x="-17" y="-25" width="7" height="9" />
        <path d="M-17 -25q3.5 -8 7 0" />
        <rect x="10" y="-25" width="7" height="9" />
        <path d="M10 -25q3.5 -8 7 0" />
        <path d="M-3 -18v-4h6v4" />
        <rect x="-31" y="-6" width="6" height="20" />
        <rect x="25" y="-6" width="6" height="20" />
        @break

    @case('towerbridge')
        <rect x="-26" y="-24" width="12" height="32" />
        <rect x="14" y="-24" width="12" height="32" />
        <path d="M-29 -26v36M-11 -26v36M-29 -16h18M-29 -6h18M-29 4h18M-29 -26l18 10M-29 -16l18 10M-29 -6l18 10
                 M11 -26v36M29 -26v36M11 -16h18M11 -6h18M11 4h18M11 -26l18 10M11 -16l18 10M11 -6l18 10" fill="none" stroke-width=".55" />
        <path d="M20 -24v-15h18M20 -35l12 -4M36 -39v8" fill="none" stroke-width="1" />
        <path d="M-14 -4h28" fill="none" stroke-dasharray="2 3" stroke-width=".8" />
        @break

    @case('monument')
        <rect x="-6" y="7" width="12" height="7" />
        <rect x="-2.8" y="-26" width="5.6" height="33" />
        <path d="M-1 -24v29M1 -24v29" fill="none" stroke-width=".4" />
        <path d="M-4.5 -26h9l-1 -2.5h-7z" />
        <path d="M0 -28.5q-4.5 -4 0 -10q4.5 6 0 10" fill="#d9a441" />
        @break

    @case('column')
        <rect x="-7" y="8" width="14" height="6" />
        <rect x="-2.4" y="-24" width="4.8" height="32" />
        <path d="M-4.2 -24h8.4l-1 -2.4h-6.4z" />
        <path d="M-1.5 -26.4v-6h3v6z" fill="{{ $ink }}" />
        <circle cx="0" cy="-34" r="1.7" fill="{{ $ink }}" />
        <path d="M-20 14h9v-3q-2 -4 -5.5 -2.5l-3.5 2z M20 14h-9v-3q2 -4 5.5 -2.5l3.5 2z" fill="{{ $ink }}" />
        @break

    @case('bank')
        <rect x="-27" y="-6" width="54" height="20" />
        <path d="M-27 -6h54" fill="none" stroke-width="2" />
        <path d="M-21 -2v16M-15 -2v16M-9 -2v16M-3 -2v16M3 -2v16M9 -2v16M15 -2v16M21 -2v16" fill="none" stroke-width=".7" />
        <path d="M-9 -6 L0 -13 L9 -6 Z" />
        @break

    @case('spire')
        <rect x="-10" y="0" width="20" height="14" />
        <path d="M-10 0 L0 -6 L10 0 Z" />
        <rect x="-4.5" y="-18" width="9" height="18" />
        <path d="M-4.5 -18 L0 -40 L4.5 -18 Z" />
        <path d="M-6 14v-7M-2 14v-7M2 14v-7M6 14v-7" fill="none" stroke-width=".7" />
        @break

    @case('museum')
        <rect x="-30" y="10" width="60" height="4" />
        <rect x="-27" y="-6" width="54" height="16" />
        <path d="M-23 -4v14M-17 -4v14M-11 -4v14M-5 -4v14M1 -4v14M7 -4v14M13 -4v14M19 -4v14M24 -4v14" fill="none" stroke-width=".9" />
        <path d="M-29 -6 L0 -19 L29 -6 Z" />
        @break

    @case('station')
        <path d="M-26 14 V-2 A26 18 0 0 1 26 -2 V14 Z" />
        <path d="M-18 14V-10M-9 14V-15M0 14V-17M9 14V-15M18 14V-10" fill="none" stroke-width=".7" />
        <rect x="23" y="-26" width="8" height="40" />
        <circle cx="27" cy="-19" r="2.4" fill="{{ $cream }}" />
        <path d="M23 -26 L27 -33 L31 -26 Z" />
        @break

    @case('hospital')
        <rect x="-31" y="-6" width="62" height="20" />
        <path d="M-27 0h54M-27 8h54" fill="none" stroke="{{ $ink }}" stroke-width="2.6" stroke-dasharray="3 3.2" />
        <path d="M-10 -6 L0 -14 L10 -6 Z" />
        <path d="M-3 14v-6h6v6" fill="{{ $ink }}" />
        @break

    @case('palace')
        <rect x="-20" y="-4" width="40" height="18" />
        <rect x="-23" y="-21" width="12" height="35" />
        <rect x="11" y="-21" width="12" height="35" />
        <path d="M-23 -21v-3h3v3h3v-3h3v3h3v-3M11 -21v-3h3v3h3v-3h3v3h3v-3" fill="none" />
        <path d="M-5 14v-8a5 5 0 0 1 10 0v8" fill="{{ $ink }}" />
        <path d="M-17 -14v5M17 -14v5" fill="none" stroke-width="1.4" />
        @break

    @case('cathedral')
        <rect x="-19" y="0" width="38" height="14" />
        <path d="M-19 0 L-11 -6 H19 V0" />
        <rect x="-7" y="-22" width="14" height="22" />
        <path d="M-7 -22v-7M-2.3 -22v-4M2.3 -22v-4M7 -22v-7" fill="none" />
        <path d="M-3 -16v6M3 -16v6" fill="none" stroke-width="1.3" />
        @break

    @case('asylum')
        <rect x="-33" y="-2" width="66" height="16" />
        <path d="M-27 4h54" fill="none" stroke="{{ $ink }}" stroke-width="2.4" stroke-dasharray="3 3.4" />
        <rect x="-9" y="-11" width="18" height="9" />
        <path d="M-9 -11 A9 9 0 0 1 9 -11 Z" />
        <path d="M0 -20v-4" fill="none" />
        @break

    @case('market')
        <rect x="-24" y="0" width="48" height="14" />
        <path d="M-27 0 L-14 -10 H14 L27 0 Z" />
        <rect x="-6" y="-14" width="12" height="4" />
        <path d="M-18 14v-6a3 3 0 0 1 6 0v6M-6 14v-6a3 3 0 0 1 6 0v6M6 14v-6a3 3 0 0 1 6 0v6" fill="none" />
        @break
@endswitch
