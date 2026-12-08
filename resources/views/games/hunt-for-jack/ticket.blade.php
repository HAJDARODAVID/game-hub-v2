@use('App\Games\HuntForJack\HuntForJackEngine')
{{-- One ticket type with how many are left. Expects $ticket, $count; optional $small --}}
<span class="hfj-ticket hfj-ticket--{{ $ticket }} @if ($count === 0) hfj-ticket--empty @endif @if ($small ?? false) hfj-ticket--small @endif"
    title="{{ HuntForJackEngine::ticketLabel($ticket) }}: {{ $count }}">
    <i class="bi {{ HuntForJackEngine::ticketIcon($ticket) }}" aria-hidden="true"></i>
    <span class="visually-hidden">{{ HuntForJackEngine::ticketLabel($ticket) }}</span>
    <span class="hfj-ticket__count">{{ $count }}</span>
</span>
