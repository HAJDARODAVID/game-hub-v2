{{--
    Shared by X/O grid games on the TV.
    Expects: $match, $state (board, players, turn), $size, $line, $lineClass ('win' | 'lose'), $names
--}}
<div class="tv-players">
    @foreach (['X', 'O'] as $symbol)
        <div class="tv-player @if ($match->isPlaying() && $state['turn'] === $symbol) tv-player--active @endif">
            <span class="ttt-mark ttt-mark--{{ strtolower($symbol) }}">{{ $symbol }}</span>
            {{ $names[$state['players'][$symbol]] ?? '?' }}
        </div>
        @if ($symbol === 'X')
            <span class="tv-players__vs">vs</span>
        @endif
    @endforeach
</div>

<div class="tv-board tv-board--{{ $size }}" role="grid">
    @foreach ($state['board'] as $i => $cell)
        <div class="tv-cell @if (in_array($i, $line, true)) tv-cell--{{ $lineClass }} @endif" wire:key="tv-cell-{{ $i }}">
            @if ($cell)
                <span class="ttt-mark ttt-mark--{{ strtolower($cell) }}">{{ $cell }}</span>
            @endif
        </div>
    @endforeach
</div>
