<?php

namespace Tests\Unit\Games;

use App\Games\GameRegistry;
use App\Games\InvalidMove;
use App\Games\HuntForJack\CityMap;
use App\Games\HuntForJack\HuntForJackEngine;
use InvalidArgumentException;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;   // boots Laravel: the engine uses __() for its messages

class HuntForJackEngineTest extends TestCase
{
    private const SHADOW = 10;   // user ids
    private const ANA = 20;
    private const BO = 30;

    private HuntForJackEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new HuntForJackEngine(new Randomizer(new Mt19937(1)));
    }

    // ---- Map helpers ------------------------------------------------------------------

    /** A neighbour of $from reachable by $transport, avoiding $except. */
    private function neighbour(int $from, string $transport = 'taxi', array $except = []): int
    {
        foreach (CityMap::routesFrom($from) as [$to, $t]) {
            if ($t === $transport && ! in_array($to, $except, true)) {
                return $to;
            }
        }
        $this->fail("Station {$from} has no {$transport} route.");
    }

    /** A station with a route of $transport. */
    private function stationWith(string $transport, array $except = []): int
    {
        foreach (CityMap::ROUTES as $route) {
            if ($route[2] === $transport && ! in_array($route[0], $except, true)) {
                return $route[0];
            }
        }
        $this->fail("No {$transport} route on the map.");
    }

    /** A station that is not $station and not next to it. */
    private function farFrom(int ...$stations): int
    {
        $near = $stations;
        foreach ($stations as $s) {
            $near = [...$near, ...array_column(CityMap::routesFrom($s), 0)];
        }
        foreach (array_keys(CityMap::STATIONS) as $candidate) {
            if (! in_array($candidate, $near, true)) {
                return $candidate;
            }
        }
        $this->fail('No free station.');
    }

    /** Shadow on $shadow, detectives far away (Ana, then Bo). */
    private function game(?int $shadow = null, ?array $detectives = null): array
    {
        $shadow ??= $this->stationWith('taxi');
        $detectives ??= [$this->farFrom($shadow), $this->farFrom($shadow, $this->farFrom($shadow))];

        return $this->engine->initialState([self::SHADOW, self::ANA, self::BO], ['stations' => [$shadow, ...$detectives]]);
    }

    private function move(array $state, int $player, int $station, string $ticket = 'taxi', bool $double = false): array
    {
        return $this->engine->applyMove($state, $player, ['station' => $station, 'ticket' => $ticket, 'double' => $double]);
    }

    /** Detective moves to any free neighbour by taxi that isn't the Shadow's station. */
    private function wander(array $state, int $player): array
    {
        $moves = $this->engine->legalMoves($state, $player);
        foreach ($moves as $station => $tickets) {
            if ($station !== $state['shadow']['station']) {
                return $this->move($state, $player, $station, $tickets[0]);
            }
        }
        $this->fail('Detective cannot wander.');
    }

    // ---- The map ----------------------------------------------------------------------

    public function test_the_map_is_one_connected_city_with_valid_routes(): void
    {
        $seen = [];
        foreach (CityMap::ROUTES as $route) {
            [$a, $b, $transport] = $route;
            $this->assertTrue(CityMap::has($a) && CityMap::has($b), "Route {$a}-{$b} uses an unknown station.");
            $this->assertLessThan($b, $a);
            $this->assertContains($transport, [...HuntForJackEngine::TRANSPORTS, 'boat']);
            $this->assertArrayNotHasKey("{$a}-{$b}-{$transport}", $seen, "Route {$a}-{$b} ({$transport}) is listed twice.");
            $seen["{$a}-{$b}-{$transport}"] = true;
        }

        // Every station can be reached by taxi alone
        $start = array_key_first(CityMap::STATIONS);
        $reached = [$start => true];
        $queue = [$start];
        while ($queue) {
            foreach (CityMap::routesFrom(array_shift($queue)) as [$to, $transport]) {
                if ($transport === 'taxi' && ! isset($reached[$to])) {
                    $reached[$to] = true;
                    $queue[] = $to;
                }
            }
        }
        $this->assertCount(count(CityMap::STATIONS), $reached);
    }

    // ---- Setup ------------------------------------------------------------------------

    public function test_first_player_is_the_shadow_and_moves_first(): void
    {
        $state = $this->engine->initialState([self::SHADOW, self::ANA, self::BO]);

        $this->assertSame(self::SHADOW, $state['shadow']['player']);
        $this->assertSame([self::ANA, self::BO], array_column($state['detectives'], 'player'));
        $this->assertSame(HuntForJackEngine::SHADOW_TICKETS, $state['shadow']['tickets']);
        $this->assertSame(['taxi' => 15, 'bus' => 10, 'metro' => 5], $state['detectives'][0]['tickets']);
        $this->assertSame(1, $state['round']);
        $this->assertSame(self::SHADOW, $this->engine->currentPlayerId($state));
        $this->assertNull($this->engine->result($state));
    }

    public function test_start_stations_are_distinct_and_no_detective_starts_next_to_the_shadow(): void
    {
        for ($seed = 1; $seed <= 30; $seed++) {
            $engine = new HuntForJackEngine(new Randomizer(new Mt19937($seed)));
            $state = $engine->initialState([1, 2, 3, 4, 5, 6]);

            $stations = [$state['shadow']['station'], ...array_column($state['detectives'], 'station')];
            $this->assertCount(6, array_unique($stations));

            $nextToShadow = array_column(CityMap::routesFrom($state['shadow']['station']), 0);
            $this->assertEmpty(array_intersect($nextToShadow, $stations));
        }
    }

    public function test_needs_two_to_six_players(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->engine->initialState([1]);
    }

    public function test_seven_players_are_too_many(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->engine->initialState([1, 2, 3, 4, 5, 6, 7]);
    }

    public function test_engine_is_registered(): void
    {
        $this->assertInstanceOf(HuntForJackEngine::class, app(GameRegistry::class)->for('hunt-for-jack'));
        $this->assertSame('tv.games.hunt-for-jack.board', app(GameRegistry::class)->tvComponent('hunt-for-jack'));
    }

    // ---- Moving -----------------------------------------------------------------------

    public function test_shadow_moves_with_a_ticket_and_it_is_logged(): void
    {
        $state = $this->game();
        $to = $this->neighbour($state['shadow']['station']);

        $state = $this->move($state, self::SHADOW, $to);

        $this->assertSame($to, $state['shadow']['station']);
        $this->assertSame(14, $state['shadow']['tickets']['taxi']);
        $this->assertSame([['round' => 1, 'ticket' => 'taxi', 'station' => $to, 'double' => false]], $state['log']);
        $this->assertSame('detectives', $state['phase']);
    }

    public function test_cannot_move_somewhere_without_a_route(): void
    {
        $state = $this->game();

        $this->expectException(InvalidMove::class);
        $this->move($state, self::SHADOW, $this->farFrom($state['shadow']['station']));
    }

    public function test_ticket_must_match_the_route(): void
    {
        $from = $this->stationWith('taxi');
        $to = $this->neighbour($from);
        $routeTypes = array_column(array_filter(CityMap::routesFrom($from), fn ($r) => $r[0] === $to), 1);
        $wrong = current(array_diff(HuntForJackEngine::TRANSPORTS, $routeTypes));

        $this->expectException(InvalidMove::class);
        $this->move($this->game($from), self::SHADOW, $to, $wrong);
    }

    public function test_hidden_ticket_works_on_any_route(): void
    {
        $from = $this->stationWith('bus');
        $to = $this->neighbour($from, 'bus');

        $state = $this->move($this->game($from), self::SHADOW, $to, 'hidden');

        $this->assertSame($to, $state['shadow']['station']);
        $this->assertSame(2, $state['shadow']['tickets']['hidden']);
        $this->assertSame(10, $state['shadow']['tickets']['bus']);
        $this->assertSame('hidden', $state['log'][0]['ticket']);
    }

    public function test_detectives_cannot_use_hidden_tickets(): void
    {
        $state = $this->move($this->game(), self::SHADOW, $this->neighbour($this->stationWith('taxi')));
        $ana = $state['detectives'][0]['station'];

        $this->expectException(InvalidMove::class);
        $this->move($state, self::ANA, $this->neighbour($ana), 'hidden');
    }

    public function test_no_moves_out_of_turn(): void
    {
        $state = $this->game();

        $this->expectException(InvalidMove::class);
        $this->expectExceptionMessage("It's not your turn.");
        $this->move($state, self::ANA, $this->neighbour($state['detectives'][0]['station']));
    }

    public function test_detectives_move_in_any_order_once_per_round(): void
    {
        $state = $this->move($this->game(), self::SHADOW, $this->neighbour($this->stationWith('taxi')));

        $this->assertTrue($this->engine->canMove($state, self::ANA));
        $this->assertTrue($this->engine->canMove($state, self::BO));

        $state = $this->wander($state, self::BO);   // Bo before Ana is fine
        $this->assertFalse($this->engine->canMove($state, self::BO));

        try {
            $bo = $state['detectives'][1]['station'];
            $this->move($state, self::BO, $this->neighbour($bo, 'taxi', [$state['shadow']['station']]));
            $this->fail('Bo moved twice.');
        } catch (InvalidMove $e) {
            $this->assertSame('You already moved this round.', $e->getMessage());
        }

        $state = $this->wander($state, self::ANA);

        $this->assertSame(2, $state['round']);
        $this->assertSame('shadow', $state['phase']);
    }

    public function test_tickets_detectives_use_go_to_the_shadow(): void
    {
        $state = $this->move($this->game(), self::SHADOW, $this->neighbour($this->stationWith('taxi')));
        $before = $state['shadow']['tickets'];

        $ana = $state['detectives'][0]['station'];
        $to = $this->neighbour($ana, 'taxi', [$state['shadow']['station']]);
        $state = $this->move($state, self::ANA, $to);

        $this->assertSame(14, $state['detectives'][0]['tickets']['taxi']);
        $this->assertSame($before['taxi'] + 1, $state['shadow']['tickets']['taxi']);
    }

    public function test_nobody_moves_onto_a_detective(): void
    {
        $shadow = $this->stationWith('taxi');
        $blocked = $this->neighbour($shadow);
        $state = $this->game($shadow, [$blocked, $this->farFrom($shadow, $blocked)]);

        $this->assertArrayNotHasKey($blocked, $this->engine->legalMoves($state, self::SHADOW));

        $this->expectException(InvalidMove::class);
        $this->expectExceptionMessage("A detective is already standing on station {$blocked}.");
        $this->move($state, self::SHADOW, $blocked);
    }

    public function test_a_detective_landing_on_the_shadow_wins_for_the_whole_team(): void
    {
        $shadowStart = $this->stationWith('taxi');
        $hideout = $this->neighbour($shadowStart);
        $anaStart = $this->neighbour($hideout, 'taxi', [$shadowStart]);
        $state = $this->game($shadowStart, [$this->farFrom($hideout, $anaStart), $this->farFrom($hideout, $anaStart, $this->farFrom($hideout, $anaStart))]);
        $state['detectives'][0]['station'] = $anaStart;   // Ana waits next to the hideout

        $state = $this->move($state, self::SHADOW, $hideout);
        $state = $this->move($state, self::ANA, $hideout);

        $this->assertSame('detectives', $state['winner']);
        $this->assertSame(self::ANA, $state['caughtBy']);
        $this->assertNull($this->engine->currentPlayerId($state));

        $result = $this->engine->result($state);
        $this->assertSame([self::ANA, self::BO], $result->winnerIds);
        $this->assertNull($result->winnerId);
    }

    // ---- Double moves -------------------------------------------------------------------

    public function test_double_move_takes_two_rounds_before_the_detectives_move(): void
    {
        $state = $this->game();
        $first = $this->neighbour($state['shadow']['station']);

        $state = $this->move($state, self::SHADOW, $first, 'taxi', double: true);

        $this->assertSame('shadow', $state['phase']);
        $this->assertSame(2, $state['round']);
        $this->assertTrue($state['double']);
        $this->assertSame(1, $state['shadow']['tickets']['double']);

        $second = array_key_first($this->engine->legalMoves($state, self::SHADOW));
        $state = $this->move($state, self::SHADOW, $second, $this->engine->legalMoves($state, self::SHADOW)[$second][0]);

        $this->assertSame('detectives', $state['phase']);
        $this->assertFalse($state['double']);
        $this->assertSame([1, 2], array_column($state['log'], 'round'));
        $this->assertSame([true, true], array_column($state['log'], 'double'));

        $state = $this->wander($this->wander($state, self::ANA), self::BO);
        $this->assertSame(3, $state['round']);
    }

    public function test_no_double_move_without_tickets(): void
    {
        $state = $this->game();
        $state['shadow']['tickets']['double'] = 0;

        $this->expectException(InvalidMove::class);
        $this->move($state, self::SHADOW, $this->neighbour($state['shadow']['station']), 'taxi', double: true);
    }

    public function test_no_double_move_in_the_last_round(): void
    {
        $state = $this->game();
        $state['round'] = HuntForJackEngine::ROUNDS;

        $this->expectException(InvalidMove::class);
        $this->move($state, self::SHADOW, $this->neighbour($state['shadow']['station']), 'taxi', double: true);
    }

    // ---- Hidden information ---------------------------------------------------------------

    public function test_detectives_and_the_tv_only_see_the_shadow_when_it_surfaces(): void
    {
        $state = $this->game();

        // Round 1: hidden from detectives and the TV, but the ticket is public
        $state = $this->move($state, self::SHADOW, $this->neighbour($state['shadow']['station']));
        foreach ([self::ANA, null] as $viewer) {
            $view = $this->engine->view($state, $viewer);
            $this->assertNull($view['shadow']['station']);
            $this->assertNull($view['log'][0]['station']);
            $this->assertSame('taxi', $view['log'][0]['ticket']);
            $this->assertSame(3, $view['nextReveal']);
        }
        $this->assertSame($state['shadow']['station'], $this->engine->view($state, self::SHADOW)['shadow']['station']);

        // Rounds 2 and 3: after the round-3 move the Shadow surfaces
        for ($round = 1; $round <= 2; $round++) {
            $state = $this->wander($this->wander($state, self::ANA), self::BO);
            $to = array_key_first($this->engine->legalMoves($state, self::SHADOW));
            $state = $this->move($state, self::SHADOW, $to, $this->engine->legalMoves($state, self::SHADOW)[$to][0]);
        }

        $view = $this->engine->view($state, self::ANA);
        $this->assertTrue($view['shadow']['surfaced']);
        $this->assertSame($state['shadow']['station'], $view['shadow']['station']);
        $this->assertSame($state['shadow']['station'], $view['log'][2]['station']);
        $this->assertNull($view['log'][1]['station']);
        $this->assertSame(8, $view['nextReveal']);

        // Round 4: under cover again, but round 3 stays in the log
        $state = $this->wander($this->wander($state, self::ANA), self::BO);
        $to = array_key_first($this->engine->legalMoves($state, self::SHADOW));
        $state = $this->move($state, self::SHADOW, $to, $this->engine->legalMoves($state, self::SHADOW)[$to][0]);

        $view = $this->engine->view($state, null);
        $this->assertNull($view['shadow']['station']);
        $this->assertNotNull($view['log'][2]['station']);
    }

    public function test_view_for_a_detective_offers_their_moves_only_on_their_turn(): void
    {
        $state = $this->game();

        $this->assertSame([], $this->engine->view($state, self::ANA)['moves']);
        $this->assertNotEmpty($this->engine->view($state, self::SHADOW)['moves']);
        $this->assertTrue($this->engine->view($state, self::SHADOW)['myTurn']);
        $this->assertSame('detective', $this->engine->view($state, self::ANA)['role']);
        $this->assertNull($this->engine->view($state, null)['role']);
    }

    // ---- End of the game and skipped turns ------------------------------------------------

    public function test_the_shadow_wins_after_surviving_every_round(): void
    {
        $state = $this->game();
        foreach ($state['detectives'] as $i => $detective) {
            $state['detectives'][$i]['tickets'] = ['taxi' => 0, 'bus' => 0, 'metro' => 0];   // stuck: they skip
        }
        // stuck detectives hand over no tickets: give the Shadow enough to never get stuck
        $state['shadow']['tickets'] = ['taxi' => 99, 'bus' => 99, 'metro' => 99, 'hidden' => 0, 'double' => 0];

        for ($round = 1; $round <= HuntForJackEngine::ROUNDS; $round++) {
            $this->assertNull($this->engine->result($state));
            $this->assertSame($round, $state['round']);
            $to = array_key_first($this->engine->legalMoves($state, self::SHADOW));
            $state = $this->move($state, self::SHADOW, $to, $this->engine->legalMoves($state, self::SHADOW)[$to][0]);
        }

        $this->assertSame('shadow', $state['winner']);
        $this->assertSame(self::SHADOW, $this->engine->result($state)->winnerId);
        $this->assertCount(HuntForJackEngine::ROUNDS, $state['log']);
    }

    public function test_a_detective_who_cannot_move_is_skipped(): void
    {
        $state = $this->game();
        $state['detectives'][1]['tickets'] = ['taxi' => 0, 'bus' => 0, 'metro' => 0];

        $state = $this->move($state, self::SHADOW, $this->neighbour($state['shadow']['station']));

        $this->assertTrue($state['detectives'][1]['moved']);
        $this->assertSame(self::ANA, $this->engine->currentPlayerId($state));

        $state = $this->wander($state, self::ANA);
        $this->assertSame(2, $state['round']);
    }

    public function test_a_shadow_who_cannot_move_skips_the_round(): void
    {
        // Detectives stuck too (so no tickets are handed over): every round is skipped to the end
        $state = $this->game();
        foreach ($state['detectives'] as $i => $detective) {
            $state['detectives'][$i]['tickets'] = ['taxi' => 0, 'bus' => 0, 'metro' => 0];
        }
        $state['shadow']['tickets'] = ['taxi' => 1, 'bus' => 0, 'metro' => 0, 'hidden' => 0, 'double' => 0];
        $where = $this->neighbour($state['shadow']['station']);

        $state = $this->move($state, self::SHADOW, $where);

        $this->assertSame(['round' => 2, 'ticket' => null, 'station' => $where, 'double' => false], $state['log'][1]);
        $this->assertCount(HuntForJackEngine::ROUNDS, $state['log']);
        $this->assertSame('shadow', $state['winner']);
    }

    public function test_tickets_handed_over_let_a_shadow_without_tickets_move_again(): void
    {
        $state = $this->move($this->game(), self::SHADOW, $this->neighbour($this->stationWith('taxi')));
        $state['shadow']['tickets'] = ['taxi' => 0, 'bus' => 0, 'metro' => 0, 'hidden' => 0, 'double' => 0];

        // Ana's spent ticket goes to the Shadow, so after the round the Shadow can move again
        $state = $this->wander($this->wander($state, self::ANA), self::BO);

        $this->assertSame('shadow', $state['phase']);
        $this->assertSame(2, $state['round']);
        $this->assertSame(2, array_sum($state['shadow']['tickets']));
    }

    public function test_the_board_has_182_stations(): void
    {
        $this->assertSame(range(1, 182), array_keys(CityMap::STATIONS));
    }

    public function test_river_boats_take_only_hidden_tickets_so_only_the_shadow_uses_them(): void
    {
        // A boat route between two piers that no street, omnibus or Underground also joins
        [$pier, $nextPier] = collect(CityMap::ROUTES)->first(fn ($r) => $r[2] === 'boat'
            && count(array_filter(CityMap::routesFrom($r[0]), fn ($x) => $x[0] === $r[1])) === 1);

        // The Shadow can sail with a hidden ticket...
        $state = $this->game($pier);
        $this->assertSame(['hidden'], $this->engine->legalMoves($state, self::SHADOW)[$nextPier]);

        // ...but not without one
        $state['shadow']['tickets']['hidden'] = 0;
        $this->assertArrayNotHasKey($nextPier, $this->engine->legalMoves($state, self::SHADOW));
        try {
            $this->move($state, self::SHADOW, $nextPier, 'taxi');
            $this->fail('Sailed without a hidden ticket.');
        } catch (InvalidMove $e) {
            $this->assertSame('The river boat needs a hidden ticket.', $e->getMessage());
        }

        // Detectives never can
        $shadow = $this->farFrom($pier, $nextPier);
        $state = $this->game($shadow, [$pier, $this->farFrom($shadow, $pier, $nextPier)]);
        $state = $this->move($state, self::SHADOW, $this->neighbour($shadow, 'taxi', [$pier]));
        $this->assertArrayNotHasKey($nextPier, $this->engine->legalMoves($state, self::ANA));

        $this->expectException(InvalidMove::class);
        $this->expectExceptionMessage('Only the Shadow can slip away by boat.');
        $this->move($state, self::ANA, $nextPier, 'taxi');
    }

    public function test_whoever_leaves_loses(): void
    {
        $state = $this->game();

        $this->assertSame([self::ANA, self::BO], $this->engine->forfeitResult($state, self::SHADOW)->winnerIds);
        $this->assertSame(self::SHADOW, $this->engine->forfeitResult($state, self::BO)->winnerId);
    }
}
