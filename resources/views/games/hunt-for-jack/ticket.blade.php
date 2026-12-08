@use('App\Games\ShadowChase\ShadowChaseEngine')
{{-- One ticket type with how many are left. Expects $ticket, $count; optional $small --}}
<span class="sc-ticket sc-ticket--{{ $ticket }} @if ($count === 0) sc-ticket--empty @endif @if ($small ?? false) sc-ticket--small @endif"
    title="{{ ShadowChaseEngine::ticketLabel($ticket) }}: {{ $count }}">
    <i class="bi {{ ShadowChaseEngine::ticketIcon($ticket) }}" aria-hidden="true"></i>
    <span class="visually-hidden">{{ ShadowChaseEngine::ticketLabel($ticket) }}</span>
    <span class="sc-ticket__count">{{ $count }}</span>
</span>
