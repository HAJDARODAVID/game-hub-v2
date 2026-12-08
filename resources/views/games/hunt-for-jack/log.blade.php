@use('App\Games\HuntForJack\HuntForJackEngine')
{{--
    The Shadow's travel log: one cell per round with the ticket used. Stations show only in
    reveal rounds (or to the Shadow / after the match: HuntForJackEngine::view() decides).
    Expects $view.

    Attribute texts are built up front in PHP: an apostrophe inside a tag confuses Livewire's
    Blade precompiler (it then skips the loop markers and the render crashes).
--}}
@php
    $byRound = collect($view['log'])->keyBy('round');
    $label = __("The Shadow's moves");
@endphp
<ol class="hfj-log" aria-label="{{ $label }}">
    @foreach (range(1, $view['rounds']) as $round)
        @php
            $entry = $byRound[$round] ?? null;
            $reveal = HuntForJackEngine::isRevealRound($round);
            $title = __('Round :n', ['n' => $round])
                . ($reveal ? ' · ' . __('the Shadow surfaces') : '')
                . ($entry ? ' · ' . ($entry['ticket'] ? HuntForJackEngine::ticketLabel($entry['ticket']) : __("couldn't move")) : '');
        @endphp
        <li class="hfj-log__cell
                @if ($entry) hfj-log__cell--{{ $entry['ticket'] ?? 'skip' }} @endif
                @if ($reveal) hfj-log__cell--reveal @endif
                @if ($round === $view['round'] && $view['winner'] === null) hfj-log__cell--now @endif"
            wire:key="hfj-log-{{ $round }}" title="{{ $title }}">
            <span class="hfj-log__round">{{ $round }}</span>
            @if ($entry)
                <i class="bi {{ $entry['ticket'] ? HuntForJackEngine::ticketIcon($entry['ticket']) : 'bi-dash-lg' }}" aria-hidden="true"></i>
                @if ($entry['station'] !== null)
                    <span class="hfj-log__station">{{ $entry['station'] }}</span>
                @endif
                @if ($entry['double'])
                    <span class="hfj-log__double">2×</span>
                @endif
            @elseif ($reveal)
                <i class="bi bi-eye-fill hfj-log__eye" aria-hidden="true"></i>
            @endif
        </li>
    @endforeach
</ol>
