<?php

namespace App\Games\HuntForJack;

use App\Games\Contracts\DecidesForfeits;
use App\Games\Contracts\GameEngine;
use App\Games\Contracts\HasTvDisplay;
use App\Games\GameResult;
use App\Games\InvalidMove;
use InvalidArgumentException;
use Random\Randomizer;

/**
 * Hidden-movement chase across London, 1888 (see CityMap). One player is Jack and moves
 * in secret; everyone else is a detective trying to land on Jack's station.
 *
 * Rules:
 *  - The match lasts 24 rounds. Each round Jack moves first, then every detective moves
 *    once, in any order. If no detective has caught Jack after round 24, Jack wins.
 *  - Moving along a route costs a ticket of that transport: taxi (cab), bus (omnibus) or
 *    metro (Underground).
 *    Detectives start with 15 taxi, 10 bus and 5 metro tickets; every ticket a detective uses
 *    is handed to Jack.
 *  - Jack starts with 15 taxi, 10 bus, 5 metro, 3 hidden and 2 double tickets.
 *    A hidden ticket replaces any transport, and the log only shows "hidden". The Thames
 *    steamers (boat routes) can only be taken with a hidden ticket, so only by Jack.
 *    A double ticket lets Jack move twice in a row; each move takes one round.
 *  - Everyone sees which ticket Jack used each round. Jack surfaces (shows their
 *    station) after moving in rounds 3, 8, 13, 18 and 24.
 *  - Nobody may move onto a station where a detective stands. A detective who moves onto
 *    Jack's station catches them: the detectives win.
 *  - A player with no possible move skips their turn.
 *
 * State (Jack is stored and named "shadow" in the state and the code: the game's earlier name,
 * kept so matches saved before the rename still load):
 *  players     list of user ids: Jack first, then the detectives in seat order
 *  shadow      Jack: ['player' => id, 'station' => int, 'tickets' => [ticket => count]]
 *  detectives  list of ['player' => id, 'station' => int, 'tickets' => [...], 'moved' => bool]
 *  round       1–24
 *  phase       'shadow' | 'detectives' | 'over'
 *  double      true between the two moves of a double move
 *  log         Jack's moves, one per round:
 *              ['round' => int, 'ticket' => ?string (null: couldn't move), 'station' => int, 'double' => bool]
 *  winner      null | 'shadow' | 'detectives'
 *  caughtBy    null | user id of the detective who made the catch
 *
 * Move: ['station' => int, 'ticket' => 'taxi'|'bus'|'metro'|'hidden', 'double' => bool (Jack only)]
 *
 * The state holds Jack's position: never render it directly, go through view().
 */
class HuntForJackEngine implements DecidesForfeits, GameEngine, HasTvDisplay
{
    public const ROUNDS = 24;

    public const REVEAL_ROUNDS = [3, 8, 13, 18, 24];

    public const MAX_DETECTIVES = 5;

    /** @var list<string> the transports, cheapest first */
    public const TRANSPORTS = ['taxi', 'bus', 'metro'];

    public const DETECTIVE_TICKETS = ['taxi' => 15, 'bus' => 10, 'metro' => 5];

    public const SHADOW_TICKETS = ['taxi' => 15, 'bus' => 10, 'metro' => 5, 'hidden' => 3, 'double' => 2];

    public const SHADOW_COLOR = '#f7971e';

    /** One per detective, in seat order. */
    public const DETECTIVE_COLORS = ['#2f6fdc', '#3f9b2f', '#7d4fd1', '#d0342c', '#0f8b8d'];

    private Randomizer $random;

    public function __construct(?Randomizer $random = null)
    {
        $this->random = $random ?? new Randomizer();
    }

    /**
     * @param  list<int>  $playerIds  turn order: the first player is Jack
     * @param  array{stations?: list<int>}  $settings  fixed start stations (same order as the players), for tests
     */
    public function initialState(array $playerIds, array $settings = []): array
    {
        $playerIds = array_values(array_map('intval', $playerIds));

        if (count($playerIds) < 2 || count($playerIds) > self::MAX_DETECTIVES + 1) {
            throw new InvalidArgumentException('Hunt for Jack needs 2 to ' . (self::MAX_DETECTIVES + 1) . ' players.');
        }

        $stations = array_values($settings['stations'] ?? $this->startStations(count($playerIds)));
        [$shadowId, $detectiveIds] = [$playerIds[0], array_slice($playerIds, 1)];

        $detectives = [];
        foreach ($detectiveIds as $i => $id) {
            $detectives[] = ['player' => $id, 'station' => (int) $stations[$i + 1], 'tickets' => self::DETECTIVE_TICKETS, 'moved' => false];
        }

        return $this->startShadowTurn([
            'players' => $playerIds,
            'shadow' => ['player' => $shadowId, 'station' => (int) $stations[0], 'tickets' => self::SHADOW_TICKETS],
            'detectives' => $detectives,
            'round' => 1,
            'phase' => 'shadow',
            'double' => false,
            'log' => [],
            'winner' => null,
            'caughtBy' => null,
        ]);
    }

    public function applyMove(array $state, int $playerId, array $move): array
    {
        if ($state['winner'] !== null) {
            throw new InvalidMove(__('The game is already over.'));
        }
        if (! $this->canMove($state, $playerId)) {
            $alreadyMoved = $state['phase'] === 'detectives' && $this->detectiveIndex($state, $playerId) !== null;

            throw new InvalidMove($alreadyMoved ? __('You already moved this round.') : __("It's not your turn."));
        }

        $station = filter_var($move['station'] ?? null, FILTER_VALIDATE_INT);
        $ticket = $move['ticket'] ?? null;
        $double = filter_var($move['double'] ?? false, FILTER_VALIDATE_BOOL);

        if ($station === false || ! CityMap::has($station)) {
            throw new InvalidMove(__('That station is not on the map.'));
        }

        $options = $this->legalMoves($state, $playerId)[$station] ?? null;

        if (! in_array($ticket, $options ?? [], true)) {
            throw new InvalidMove($this->whyNot($state, $playerId, $station, $options));
        }

        return $state['phase'] === 'shadow'
            ? $this->moveShadow($state, $station, $ticket, $double)
            : $this->moveDetective($state, $playerId, $station, $ticket);
    }

    /**
     * Whose turn it is, or null when the match is over. While the detectives move (in any
     * order) this is the first one who hasn't moved yet; use canMove() to ask about a player.
     */
    public function currentPlayerId(array $state): ?int
    {
        return match ($state['phase']) {
            'shadow' => $state['shadow']['player'],
            'detectives' => collect($state['detectives'])->firstWhere('moved', false)['player'] ?? null,
            default => null,
        };
    }

    /** May this player move right now? */
    public function canMove(array $state, int $playerId): bool
    {
        if ($state['phase'] === 'shadow') {
            return $state['shadow']['player'] === $playerId;
        }
        if ($state['phase'] === 'detectives') {
            $i = $this->detectiveIndex($state, $playerId);

            return $i !== null && ! $state['detectives'][$i]['moved'];
        }

        return false;
    }

    /**
     * Where this player can go right now, and with which tickets.
     *
     * @return array<int, list<string>> station => tickets, sorted by station
     */
    public function legalMoves(array $state, int $playerId): array
    {
        if (! $this->canMove($state, $playerId)) {
            return [];
        }

        $detectiveStations = array_column($state['detectives'], 'station');

        if ($state['phase'] === 'shadow') {
            return $this->movesFrom($state['shadow']['station'], $state['shadow']['tickets'], $detectiveStations, true);
        }

        $me = $state['detectives'][$this->detectiveIndex($state, $playerId)];

        return $this->movesFrom($me['station'], $me['tickets'], $detectiveStations, false);
    }

    public function result(array $state): ?GameResult
    {
        return match ($state['winner']) {
            'shadow' => GameResult::win($state['shadow']['player']),
            'detectives' => GameResult::team(array_column($state['detectives'], 'player')),
            default => null,
        };
    }

    /** Whoever leaves loses: Jack leaving hands the win to every detective, and vice versa. */
    public function forfeitResult(array $state, int $leaverId): GameResult
    {
        return $leaverId === $state['shadow']['player']
            ? GameResult::team(array_column($state['detectives'], 'player'))
            : GameResult::win($state['shadow']['player']);
    }

    /**
     * What one player (or the TV, with null) is allowed to see. Jack's station is
     * only included for Jack's own player, while they have surfaced, and after the match.
     *
     * @return array{
     *     role: 'shadow'|'detective'|null, round: int, rounds: int, phase: string, double: bool,
     *     winner: ?string, caughtBy: ?int, nextReveal: ?int, myTurn: bool, moves: array<int, list<string>>,
     *     shadow: array{player: int, station: ?int, surfaced: bool, tickets: array<string, int>, color: string},
     *     detectives: list<array{player: int, number: int, station: int, tickets: array<string, int>, moved: bool, color: string}>,
     *     log: list<array{round: int, ticket: ?string, double: bool, reveal: bool, station: ?int}>,
     * }
     */
    public function view(array $state, ?int $viewerId): array
    {
        $over = $state['winner'] !== null;
        $isShadow = $viewerId !== null && $viewerId === $state['shadow']['player'];
        $last = $state['log'] === [] ? null : $state['log'][array_key_last($state['log'])];
        $surfaced = $last !== null && self::isRevealRound($last['round']);
        $lastLogged = $last['round'] ?? 0;

        $detectives = [];
        foreach ($state['detectives'] as $i => $detective) {
            $detectives[] = [
                'player' => $detective['player'],
                'number' => $i + 1,
                'station' => $detective['station'],
                'tickets' => $detective['tickets'],
                'moved' => $detective['moved'],
                'color' => self::DETECTIVE_COLORS[$i] ?? '#adb5bd',
            ];
        }

        return [
            'role' => $isShadow ? 'shadow' : ($viewerId !== null && $this->detectiveIndex($state, $viewerId) !== null ? 'detective' : null),
            'round' => $state['round'],
            'rounds' => self::ROUNDS,
            'phase' => $state['phase'],
            'double' => $state['double'],
            'winner' => $state['winner'],
            'caughtBy' => $state['caughtBy'],
            'nextReveal' => collect(self::REVEAL_ROUNDS)->first(fn (int $r) => $r > $lastLogged),
            'myTurn' => $viewerId !== null && $this->canMove($state, $viewerId),
            'moves' => $viewerId !== null ? $this->legalMoves($state, $viewerId) : [],
            'shadow' => [
                'player' => $state['shadow']['player'],
                'station' => $isShadow || $over || $surfaced ? $state['shadow']['station'] : null,
                'surfaced' => $surfaced,
                'tickets' => $state['shadow']['tickets'],
                'color' => self::SHADOW_COLOR,
            ],
            'detectives' => $detectives,
            'log' => array_map(fn (array $entry) => [
                'round' => $entry['round'],
                'ticket' => $entry['ticket'],
                'double' => $entry['double'],
                'reveal' => self::isRevealRound($entry['round']),
                'station' => $isShadow || $over || self::isRevealRound($entry['round']) ? $entry['station'] : null,
            ], $state['log']),
        ];
    }

    public static function isRevealRound(int $round): bool
    {
        return in_array($round, self::REVEAL_ROUNDS, true);
    }

    /** Display name of a ticket. */
    public static function ticketLabel(string $ticket): string
    {
        return match ($ticket) {
            'taxi' => __('Cab'),
            'bus' => __('Omnibus'),
            'metro' => __('Underground'),
            'hidden' => __('Hidden'),
            'double' => __('Double move'),
            default => $ticket,
        };
    }

    /** Bootstrap icon of a ticket. */
    public static function ticketIcon(string $ticket): string
    {
        return match ($ticket) {
            'taxi' => 'bi-taxi-front-fill',
            'bus' => 'bi-bus-front-fill',
            'metro' => 'bi-train-front-fill',
            'hidden' => 'bi-incognito',
            'double' => 'bi-fast-forward-fill',
            default => 'bi-ticket',
        };
    }

    public function boardComponent(): string
    {
        return 'games.hunt-for-jack.board';
    }

    public function tvComponent(): string
    {
        return 'tv.games.hunt-for-jack.board';
    }

    // ---- Turn flow ------------------------------------------------------------------

    private function moveShadow(array $state, int $station, string $ticket, bool $double): array
    {
        if ($double) {
            if ($state['double']) {
                throw new InvalidMove(__('You are already making a double move.'));
            }
            if ($state['shadow']['tickets']['double'] < 1) {
                throw new InvalidMove(__('You have no double-move tickets left.'));
            }
            if ($state['round'] >= self::ROUNDS) {
                throw new InvalidMove(__('There is no round left for a double move.'));
            }
            $state['shadow']['tickets']['double']--;
        }

        $state['shadow']['station'] = $station;
        $state['shadow']['tickets'][$ticket]--;
        $state['log'][] = ['round' => $state['round'], 'ticket' => $ticket, 'station' => $station, 'double' => $double || $state['double']];

        if ($double) {
            // First half of a double move: the second one happens in the next round, before the detectives
            $state['double'] = true;
            $state['round']++;

            return $this->startShadowTurn($state);
        }

        $state['double'] = false;

        return $this->startDetectivesTurn($state);
    }

    private function moveDetective(array $state, int $playerId, int $station, string $ticket): array
    {
        $i = $this->detectiveIndex($state, $playerId);

        $state['detectives'][$i]['station'] = $station;
        $state['detectives'][$i]['tickets'][$ticket]--;
        $state['detectives'][$i]['moved'] = true;
        $state['shadow']['tickets'][$ticket]++;   // spent tickets go to Jack

        if ($station === $state['shadow']['station']) {
            $state['phase'] = 'over';
            $state['winner'] = 'detectives';
            $state['caughtBy'] = $playerId;

            return $state;
        }

        return $this->skipStuckDetectives($state);
    }

    /** Jack's turn; skipped (logged without a ticket) when they can't go anywhere. */
    private function startShadowTurn(array $state): array
    {
        $state['phase'] = 'shadow';

        if ($this->legalMoves($state, $state['shadow']['player']) !== []) {
            return $state;
        }

        $state['log'][] = ['round' => $state['round'], 'ticket' => null, 'station' => $state['shadow']['station'], 'double' => $state['double']];
        $state['double'] = false;

        return $this->startDetectivesTurn($state);
    }

    private function startDetectivesTurn(array $state): array
    {
        $state['phase'] = 'detectives';
        foreach ($state['detectives'] as $i => $detective) {
            $state['detectives'][$i]['moved'] = false;
        }

        return $this->skipStuckDetectives($state);
    }

    /** Detectives who can't go anywhere skip their move; when all have moved the round ends. */
    private function skipStuckDetectives(array $state): array
    {
        foreach ($state['detectives'] as $i => $detective) {
            if (! $detective['moved'] && $this->legalMoves($state, $detective['player']) === []) {
                $state['detectives'][$i]['moved'] = true;
            }
        }

        if (in_array(false, array_column($state['detectives'], 'moved'), true)) {
            return $state;
        }

        if ($state['round'] >= self::ROUNDS) {
            $state['phase'] = 'over';
            $state['winner'] = 'shadow';

            return $state;
        }

        $state['round']++;

        return $this->startShadowTurn($state);
    }

    // ---- Helpers ----------------------------------------------------------------------

    /**
     * @param  list<int>  $blocked  stations nobody may move to (where detectives stand)
     * @return array<int, list<string>>
     */
    private function movesFrom(int $from, array $tickets, array $blocked, bool $mayHide): array
    {
        $moves = [];

        foreach (CityMap::routesFrom($from) as [$to, $transport]) {
            if (in_array($to, $blocked, true)) {
                continue;
            }
            // Boats (Thames steamers) only take hidden tickets
            if ($transport !== 'boat' && ($tickets[$transport] ?? 0) > 0) {
                $moves[$to][$transport] = true;
            }
            if ($mayHide && ($tickets['hidden'] ?? 0) > 0) {
                $moves[$to]['hidden'] = true;
            }
        }

        ksort($moves);
        $order = [...self::TRANSPORTS, 'hidden'];

        return array_map(fn (array $set) => array_values(array_intersect($order, array_keys($set))), $moves);
    }

    private function whyNot(array $state, int $playerId, int $station, ?array $options): string
    {
        $from = $state['phase'] === 'shadow'
            ? $state['shadow']['station']
            : $state['detectives'][$this->detectiveIndex($state, $playerId)]['station'];

        if (! in_array($station, array_column(CityMap::routesFrom($from), 0), true)) {
            return __("You can't get to station :to from station :from.", ['to' => $station, 'from' => $from]);
        }
        if (in_array($station, array_column($state['detectives'], 'station'), true)) {
            return __('A detective is already standing on station :n.', ['n' => $station]);
        }
        $transports = array_column(array_filter(CityMap::routesFrom($from), fn ($r) => $r[0] === $station), 1);
        if ($transports === ['boat']) {
            return $state['phase'] === 'shadow'
                ? __('The river boat needs a hidden ticket.')
                : __('Only Jack can slip away by boat.');
        }

        return $options === null
            ? __("You don't have a ticket to get to station :n.", ['n' => $station])
            : __("You can't use that ticket to get to station :n.", ['n' => $station]);
    }

    private function detectiveIndex(array $state, int $playerId): ?int
    {
        foreach ($state['detectives'] as $i => $detective) {
            if ($detective['player'] === $playerId) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Random distinct start stations: Jack first, then one per detective.
     * No detective starts right next to Jack (that would be an instant catch).
     *
     * @return list<int>
     */
    private function startStations(int $players): array
    {
        $stations = $this->random->shuffleArray(array_keys(CityMap::STATIONS));
        $shadow = array_shift($stations);
        $nextToShadow = array_column(CityMap::routesFrom($shadow), 0);

        $detectives = array_values(array_filter($stations, fn (int $s) => ! in_array($s, $nextToShadow, true)));

        return [$shadow, ...array_slice($detectives, 0, $players - 1)];
    }
}
