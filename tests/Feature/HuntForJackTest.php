<?php

namespace Tests\Feature;

use App\Actions\Matches\MakeMove;
use App\Actions\Matches\RequestRematch;
use App\Actions\Matches\StartMatch;
use App\Actions\Rooms\CloseRoom;
use App\Actions\Rooms\CreateRoom;
use App\Actions\Rooms\InvitePlayer;
use App\Actions\Rooms\RespondToInvite;
use App\Actions\Tv\PairTvScreen;
use App\Enums\MatchStatus;
use App\Enums\RoomStatus;
use App\Games\PlayerStats;
use App\Games\HuntForJack\CityMap;
use App\Games\HuntForJack\HuntForJackEngine;
use App\Http\Controllers\HuntForJackMapController;
use App\Livewire\Games\HuntForJack\Board;
use App\Livewire\Rooms\Show;
use App\Livewire\Tv\Games\HuntForJack\Board as TvBoard;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Room;
use App\Models\TvScreen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HuntForJackTest extends TestCase
{
    use RefreshDatabase;

    private Game $game;
    private User $host;
    private User $ana;
    private User $bo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->game = Game::factory()->create(['slug' => 'hunt-for-jack', 'title' => 'Hunt for Jack', 'min_players' => 2, 'max_players' => 6]);
        $this->host = User::factory()->create(['username' => 'host']);
        $this->ana = User::factory()->create(['username' => 'ana']);
        $this->bo = User::factory()->create(['username' => 'bo']);
    }

    /** Host (seat 1), ana (seat 2), bo (seat 3). */
    private function room(): Room
    {
        $room = app(CreateRoom::class)->handle($this->host, $this->game);
        foreach (['ana' => $this->ana, 'bo' => $this->bo] as $name => $user) {
            app(RespondToInvite::class)->accept(app(InvitePlayer::class)->handle($room, $this->host, $name), $user);
        }

        return $room->fresh();
    }

    /**
     * Start a match with known positions: the Shadow on a taxi station, ana one taxi ride away
     * from the Shadow's first hideout, bo far away.
     *
     * @return array{GameMatch, int, int} match, the Shadow's hideout, ana's start
     */
    private function startWithPositions(Room $room): array
    {
        $match = app(StartMatch::class)->handle($room, $this->host);

        $shadow = CityMap::ROUTES[0][0];
        $hideout = $this->taxiNeighbour($shadow);
        $ana = $this->taxiNeighbour($hideout, [$shadow]);
        $bo = collect(array_keys(CityMap::STATIONS))->first(fn ($s) => ! in_array($s, [$shadow, $hideout, $ana], true)
            && ! in_array($s, array_column(CityMap::routesFrom($shadow), 0), true)
            && ! in_array($s, array_column(CityMap::routesFrom($hideout), 0), true));

        $state = app(HuntForJackEngine::class)->initialState($match->state['players'], ['stations' => [$shadow, $ana, $bo]]);
        $match->update(['state' => $state]);

        return [$match->fresh(), $hideout, $ana];
    }

    private function taxiNeighbour(int $from, array $except = []): int
    {
        foreach (CityMap::routesFrom($from) as [$to, $transport]) {
            if ($transport === 'taxi' && ! in_array($to, $except, true)) {
                return $to;
            }
        }
        $this->fail("No taxi from {$from}.");
    }

    private function move(GameMatch $match, User $player, int $station, string $ticket = 'taxi'): GameMatch
    {
        return app(MakeMove::class)->handle($match, $player, ['station' => $station, 'ticket' => $ticket]);
    }

    // ---- Roles and results -------------------------------------------------------------

    public function test_the_first_seat_is_the_shadow_and_the_others_are_detectives(): void
    {
        $match = app(StartMatch::class)->handle($this->room(), $this->host);

        $this->assertSame($this->host->id, $match->state['shadow']['player']);
        $this->assertSame([$this->ana->id, $this->bo->id], array_column($match->state['detectives'], 'player'));
    }

    public function test_catching_the_shadow_is_a_win_for_every_detective(): void
    {
        $room = $this->room();
        [$match, $hideout] = $this->startWithPositions($room);

        $match = $this->move($match, $this->host, $hideout);
        $match = $this->move($match, $this->ana, $hideout);

        $this->assertSame(MatchStatus::Finished, $match->status);
        $this->assertNull($match->winner_id);
        $this->assertSame([$this->ana->id, $this->bo->id], $match->winnerIds());
        $this->assertTrue($match->isWinner($this->bo));
        $this->assertFalse($match->isDraw());
        $this->assertSame(RoomStatus::Finished, $room->fresh()->status);

        $this->assertSame(1, PlayerStats::for($this->ana, $this->game)->wins);
        $this->assertSame(1, PlayerStats::for($this->bo, $this->game)->wins);
        $host = PlayerStats::for($this->host, $this->game);
        $this->assertSame([1, 0, 1, 0], [$host->played, $host->wins, $host->losses, $host->draws]);
    }

    public function test_the_shadow_role_rotates_on_a_rematch(): void
    {
        $room = $this->room();
        [$match, $hideout] = $this->startWithPositions($room);
        $this->move($this->move($match, $this->host, $hideout), $this->ana, $hideout);

        foreach ([$this->host, $this->ana, $this->bo] as $player) {
            $next = app(RequestRematch::class)->handle($room->fresh(), $player);
        }

        $this->assertSame($this->ana->id, $next->state['shadow']['player']);
    }

    public function test_the_shadow_leaving_hands_the_win_to_the_detectives(): void
    {
        $room = $this->room();
        $match = app(StartMatch::class)->handle($room, $this->host);

        app(CloseRoom::class)->handle($room, $this->host);

        $match->refresh();
        $this->assertSame([$this->ana->id, $this->bo->id], $match->winnerIds());
        $this->assertSame($this->host->id, $match->forfeited_by);
        $this->assertSame(1, PlayerStats::for($this->bo, $this->game)->wins);
    }

    public function test_a_detective_leaving_hands_the_win_to_the_shadow(): void
    {
        $room = $this->room();
        $match = app(StartMatch::class)->handle($room, $this->host);

        app(CloseRoom::class)->handle($room, $this->bo);

        $match->refresh();
        $this->assertSame($this->host->id, $match->winner_id);
        $this->assertSame([$this->host->id], $match->winnerIds());
        $this->assertSame(0, PlayerStats::for($this->ana, $this->game)->wins);
    }

    public function test_the_leave_button_names_who_would_win(): void
    {
        $room = $this->room();
        app(StartMatch::class)->handle($room, $this->host);

        Livewire::actingAs($this->bo)->test(Show::class, ['room' => $room->fresh()])
            ->assertSee('Leave the game? host wins');
    }

    // ---- The board ------------------------------------------------------------------------

    public function test_players_move_from_the_board(): void
    {
        [$match, $hideout] = $this->startWithPositions($this->room());

        Livewire::actingAs($this->host)->test(Board::class, ['match' => $match])
            ->assertSee('Your turn — move the Shadow')
            ->assertSeeHtml('hfj-target')
            ->call('travel', $hideout, 'taxi')
            ->assertHasNoErrors();

        $this->assertSame($hideout, $match->fresh()->state['shadow']['station']);
    }

    public function test_illegal_moves_show_an_error(): void
    {
        [$match] = $this->startWithPositions($this->room());

        Livewire::actingAs($this->ana)->test(Board::class, ['match' => $match])
            ->call('travel', 1, 'taxi')
            ->assertHasErrors('move');
    }

    public function test_detectives_and_the_tv_never_get_the_shadows_hidden_station(): void
    {
        $room = $this->room();
        [$match, $hideout] = $this->startWithPositions($room);
        $match = $this->move($match, $this->host, $hideout);

        $board = Livewire::actingAs($this->ana)->test(Board::class, ['match' => $match])
            ->assertSee('Your turn — move your detective')
            ->assertDontSeeHtml('hfj-pawn--shadow')
            ->assertDontSee('The Shadow: host');

        // The snapshot sent to the browser only identifies the match; it never carries its state
        $this->assertSame(['class' => GameMatch::class, 'key' => $match->id, 's' => 'mdl'], $board->snapshot['data']['match'][1]);
        $this->assertStringNotContainsString('"station"', json_encode($board->snapshot));

        Livewire::actingAs($this->host)->test(Board::class, ['match' => $match])
            ->assertSeeHtml('hfj-pawn--shadow')
            ->assertSee('You are the Shadow');

        $screen = TvScreen::create();
        $screen->issueCode();
        app(PairTvScreen::class)->handle($room, $this->host, $screen->fresh()->code);

        Livewire::withCookie(TvScreen::COOKIE, $screen->fresh()->token)
            ->test(TvBoard::class, ['match' => $match, 'screen' => $screen->fresh()])
            ->assertSee('Detectives: ana, bo')
            ->assertDontSeeHtml('hfj-pawn--shadow');
    }

    public function test_everyone_sees_the_shadow_when_it_surfaces(): void
    {
        [$match] = $this->startWithPositions($this->room());
        $state = $match->state;
        $station = $state['shadow']['station'];
        $state['round'] = 3;
        $state['phase'] = 'detectives';
        $state['log'] = [
            ['round' => 1, 'ticket' => 'taxi', 'station' => $station, 'double' => false],
            ['round' => 2, 'ticket' => 'hidden', 'station' => $station, 'double' => false],
            ['round' => 3, 'ticket' => 'bus', 'station' => $station, 'double' => false],
        ];
        $match->update(['state' => $state]);

        Livewire::actingAs($this->bo)->test(Board::class, ['match' => $match->fresh()])
            ->assertSeeHtml('hfj-pawn--surfaced')
            ->assertSee("The Shadow surfaced on station {$station}!");
    }

    // ---- The rename from Shadow Chase ---------------------------------------------------

    public function test_the_shadow_chase_catalogue_row_becomes_hunt_for_jack_with_its_rooms(): void
    {
        $this->game->update(['slug' => 'shadow-chase', 'title' => 'Shadow Chase']);
        $room = $this->room();

        (include database_path('migrations/2026_12_08_100000_rename_shadow_chase_to_hunt_for_jack.php'))->up();

        $game = $this->game->fresh();
        $this->assertSame(['hunt-for-jack', 'Hunt for Jack', 'img/games/covers/hunt-for-jack.svg'], [$game->slug, $game->title, $game->cover]);
        $this->assertSame($game->id, $room->fresh()->game_id);
        $this->assertSame(1, Game::where('slug', 'like', '%chase%')->orWhere('slug', 'hunt-for-jack')->count());
    }

    // ---- The board image ----------------------------------------------------------------

    public function test_the_board_image_is_public_and_cached_under_a_versioned_url(): void
    {
        $version = HuntForJackMapController::version();

        $response = $this->get(route('hunt-for-jack.map', ['v' => $version]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8');

        $this->assertStringContainsString('immutable', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('LONDON', $response->getContent());
        $this->assertStringContainsString('>182</text>', $response->getContent());
        $this->assertStringNotContainsString('>183</text>', $response->getContent());

        // An old version is still served, but only cached briefly
        $stale = $this->get(route('hunt-for-jack.map', ['v' => 'old']))->assertOk();
        $this->assertStringNotContainsString('immutable', $stale->headers->get('Cache-Control'));
    }

    public function test_the_board_draws_the_image_under_the_pawns(): void
    {
        [$match] = $this->startWithPositions($this->room());

        Livewire::actingAs($this->ana)->test(Board::class, ['match' => $match])
            ->assertSeeHtml('hfj-map__base')
            ->assertSeeHtml(route('hunt-for-jack.map', ['v' => HuntForJackMapController::version()]));
    }

    public function test_the_end_of_the_match_is_announced(): void
    {
        [$match, $hideout] = $this->startWithPositions($this->room());
        $match = $this->move($this->move($match, $this->host, $hideout), $this->ana, $hideout);

        Livewire::actingAs($this->ana)->test(Board::class, ['match' => $match])
            ->assertSee("You caught the Shadow on station {$hideout}!");
        Livewire::actingAs($this->bo)->test(Board::class, ['match' => $match])
            ->assertSee("ana caught the Shadow on station {$hideout} — detectives win!");
        Livewire::actingAs($this->host)->test(Board::class, ['match' => $match])
            ->assertSee("ana caught you on station {$hideout}");
    }
}
