{{-- Updates arrive in real time (Reverb); the slow poll is a safety net and keeps the pairing code fresh --}}
<div class="tv-screen" wire:poll.30s>
    @if (! $room)
        {{-- Not paired: show the code to type on a phone --}}
        <div class="tv-pair">
            <div class="tv-brand">{{ config('app.name', 'Game Hub') }} <span>TV</span></div>
            <p class="tv-pair__hint">{{ __('Open your room on your phone, tap the TV button and enter this code:') }}</p>
            <div class="tv-code" aria-label="{{ __('Pairing code') }}">
                @foreach (str_split($screen->code ?? '') as $char)
                    <span>{{ $char }}</span>
                @endforeach
            </div>
            <p class="tv-pair__small">{{ __('The code changes every :minutes minutes.', ['minutes' => \App\Models\TvScreen::CODE_MINUTES]) }}</p>
        </div>
    @else
        <header class="tv-header">
            <div class="tv-brand tv-brand--small">{{ config('app.name', 'Game Hub') }} <span>TV</span></div>
            <div class="tv-header__room">
                <div class="tv-header__name">{{ $room->name }}</div>
                <div class="tv-header__game">{{ $room->game->title }} · {{ __('Host') }}: {{ $room->host->username }}</div>
            </div>
        </header>

        @if ($match && $tvComponent)
            <livewire:is :component="$tvComponent" :match="$match" :screen="$screen" :key="'tv-match-' . $match->id" />
        @elseif (! $tvComponent)
            <div class="tv-waiting">
                <p>{{ __("This game can't be shown on a TV.") }}</p>
            </div>
        @else
            {{-- Waiting room --}}
            <div class="tv-waiting">
                <h2>{{ __('Waiting for the host to start the game…') }}</h2>
                <ul class="tv-waiting__players">
                    @foreach ($players as $player)
                        <li wire:key="tv-player-{{ $player->id }}">
                            <span class="seat">{{ $player->seat }}</span>{{ $player->user->username }}
                        </li>
                    @endforeach
                </ul>
                <p class="tv-waiting__count">{{ $players->count() }}/{{ $room->game->max_players }} {{ __('players') }}</p>
            </div>
        @endif
    @endif
</div>
