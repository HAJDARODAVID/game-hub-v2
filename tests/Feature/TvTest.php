<?php

namespace Tests\Feature;

use App\Actions\Matches\MakeMove;
use App\Actions\Matches\StartMatch;
use App\Actions\Rooms\CloseRoom;
use App\Actions\Rooms\CreateRoom;
use App\Actions\Rooms\InvitePlayer;
use App\Actions\Rooms\RespondToInvite;
use App\Actions\Tv\PairTvScreen;
use App\Actions\Tv\UnpairTvScreen;
use App\Events\TvUpdated;
use App\Livewire\Rooms\Show;
use App\Livewire\Tv\Games\TicTacToe\Board as TvTicTacToeBoard;
use App\Livewire\Tv\Screen;
use App\Models\Game;
use App\Models\Room;
use App\Models\TvScreen;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class TvTest extends TestCase
{
    use RefreshDatabase;

    private Game $game;
    private User $host;
    private User $friend;

    protected function setUp(): void
    {
        parent::setUp();

        $this->game = Game::factory()->create(['slug' => 'tic-tac-toe', 'title' => 'Tic Tac Toe', 'min_players' => 2, 'max_players' => 2]);
        $this->host = User::factory()->create(['username' => 'host']);
        $this->friend = User::factory()->create(['username' => 'friend']);
    }

    private function fullRoom(?Game $game = null): Room
    {
        $room = app(CreateRoom::class)->handle($this->host, $game ?? $this->game);
        app(RespondToInvite::class)->accept(app(InvitePlayer::class)->handle($room, $this->host, 'friend'), $this->friend);

        return $room->fresh();
    }

    private function screenWithCode(): TvScreen
    {
        $screen = TvScreen::create();
        $screen->issueCode();

        return $screen->fresh();
    }

    private function pairedScreen(Room $room): TvScreen
    {
        $screen = $this->screenWithCode();
        app(PairTvScreen::class)->handle($room, $this->host, $screen->code);

        return $screen->fresh();
    }

    // ---- The /tv page -----------------------------------------------------

    public function test_tv_page_needs_no_login_and_shows_a_pairing_code(): void
    {
        $response = $this->get('/tv')->assertOk()->assertCookie(TvScreen::COOKIE);

        $screen = TvScreen::sole();
        $this->assertTrue($screen->hasValidCode());
        $this->assertNull($screen->room_id);
        $response->assertSeeInOrder(str_split($screen->code));
    }

    public function test_the_same_tv_keeps_its_screen(): void
    {
        $this->get('/tv');
        $screen = TvScreen::sole();

        $this->withCookie(TvScreen::COOKIE, $screen->token)->get('/tv')->assertOk();

        $this->assertSame(1, TvScreen::count());
    }

    public function test_an_unknown_cookie_gets_a_new_screen(): void
    {
        $this->withCookie(TvScreen::COOKIE, 'nope')->get('/tv')->assertOk();

        $this->assertSame(1, TvScreen::count());
    }

    // ---- Pairing ----------------------------------------------------------

    public function test_host_pairs_a_tv_with_its_code(): void
    {
        $room = $this->fullRoom();
        $screen = $this->screenWithCode();
        Event::fake([TvUpdated::class]);

        // typed in lower case with a space: still accepted
        app(PairTvScreen::class)->handle($room, $this->host, ' ' . strtolower(substr($screen->code, 0, 3)) . ' ' . substr($screen->code, 3));

        $screen->refresh();
        $this->assertSame($room->id, $screen->room_id);
        $this->assertSame($this->host->id, $screen->paired_by);
        $this->assertNull($screen->code);
        Event::assertDispatched(TvUpdated::class, fn (TvUpdated $e) => $e->channelKey === $screen->channel_key);
    }

    public function test_wrong_code_is_rejected(): void
    {
        $room = $this->fullRoom();
        $this->screenWithCode();

        $this->expectException(ValidationException::class);
        app(PairTvScreen::class)->handle($room, $this->host, 'ZZZZZZ');
    }

    public function test_expired_code_is_rejected(): void
    {
        $room = $this->fullRoom();
        $screen = $this->screenWithCode();
        $this->travel(TvScreen::CODE_MINUTES + 1)->minutes();

        $this->expectException(ValidationException::class);
        app(PairTvScreen::class)->handle($room, $this->host, $screen->code);
    }

    public function test_guessing_codes_is_rate_limited(): void
    {
        $room = $this->fullRoom();
        $screen = $this->screenWithCode();

        for ($i = 0; $i < PairTvScreen::MAX_ATTEMPTS; $i++) {
            try {
                app(PairTvScreen::class)->handle($room, $this->host, 'WRONG' . $i);
            } catch (ValidationException) {
            }
        }

        try {
            app(PairTvScreen::class)->handle($room, $this->host, $screen->code);
            $this->fail('The right code should be refused after too many wrong ones.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Too many attempts', $e->errors()['tvCode'][0]);
        }
        $this->assertNull($screen->fresh()->room_id);
    }

    public function test_only_the_host_can_pair(): void
    {
        $room = $this->fullRoom();
        $screen = $this->screenWithCode();

        $this->expectException(AuthorizationException::class);
        app(PairTvScreen::class)->handle($room, $this->friend, $screen->code);
    }

    public function test_games_without_a_tv_view_cannot_be_paired(): void
    {
        $other = Game::factory()->create(['slug' => 'no-tv-game']);
        $room = $this->fullRoom($other);
        $screen = $this->screenWithCode();

        $this->expectException(ValidationException::class);
        app(PairTvScreen::class)->handle($room, $this->host, $screen->code);
    }

    public function test_host_disconnects_a_tv(): void
    {
        $room = $this->fullRoom();
        $screen = $this->pairedScreen($room);
        Event::fake([TvUpdated::class]);

        app(UnpairTvScreen::class)->handle($room, $this->host, $screen->id);

        $this->assertNull($screen->fresh()->room_id);
        Event::assertDispatched(TvUpdated::class, fn (TvUpdated $e) => $e->channelKey === $screen->channel_key);
    }

    // ---- Real time --------------------------------------------------------

    public function test_moves_reach_the_paired_tv(): void
    {
        $room = $this->fullRoom();
        $screen = $this->pairedScreen($room);
        $match = app(StartMatch::class)->handle($room, $this->host);
        Event::fake([TvUpdated::class]);

        app(MakeMove::class)->handle($match, $this->host, ['cell' => 4]);

        Event::assertDispatched(TvUpdated::class, fn (TvUpdated $e) => $e->channelKey === $screen->channel_key);
    }

    public function test_tv_events_use_a_public_channel_named_after_the_screen(): void
    {
        $channels = (new TvUpdated('abc'))->broadcastOn();

        $this->assertSame('tv.abc', $channels[0]->name);
        $this->assertSame([], (new TvUpdated('abc'))->broadcastWith());
    }

    // ---- What the TV shows ------------------------------------------------

    public function test_paired_tv_shows_the_waiting_room(): void
    {
        $room = $this->fullRoom();
        $screen = $this->pairedScreen($room);

        Livewire::test(Screen::class, ['screen' => $screen])
            ->assertSee($room->name)
            ->assertSee('Waiting for the host to start')
            ->assertSee('friend');
    }

    public function test_paired_tv_shows_the_board_once_the_match_starts(): void
    {
        $room = $this->fullRoom();
        $screen = $this->pairedScreen($room);
        app(StartMatch::class)->handle($room, $this->host);

        Livewire::test(Screen::class, ['screen' => $screen])
            ->assertSeeLivewire(TvTicTacToeBoard::class);
    }

    public function test_tv_board_shows_moves_and_the_winner(): void
    {
        $room = $this->fullRoom();
        $screen = $this->pairedScreen($room);
        $match = app(StartMatch::class)->handle($room, $this->host);
        $first = $match->state['players']['X'];
        $second = $match->state['players']['O'];
        $users = [$first => User::find($first), $second => User::find($second)];

        foreach ([0, 3, 1, 4, 2] as $i => $cell) {
            $match = app(MakeMove::class)->handle($match, $users[$i % 2 === 0 ? $first : $second], ['cell' => $cell]);
        }

        Livewire::test(TvTicTacToeBoard::class, ['match' => $match, 'screen' => $screen])
            ->assertSee(User::find($first)->username . ' wins!')
            ->assertSeeHtml('tv-cell--win');
    }

    public function test_closing_the_room_sends_the_tv_back_to_a_code(): void
    {
        $room = $this->fullRoom();
        $screen = $this->pairedScreen($room);
        app(CloseRoom::class)->handle($room, $this->host);

        Livewire::test(Screen::class, ['screen' => $screen])
            ->assertSee('enter this code');

        $screen->refresh();
        $this->assertNull($screen->room_id);
        $this->assertTrue($screen->hasValidCode());
    }

    public function test_tv_updates_only_work_with_the_tv_cookie(): void
    {
        $screen = $this->screenWithCode();

        Livewire::test(Screen::class, ['screen' => $screen])
            ->call('$refresh')
            ->assertForbidden();

        Livewire::withCookie(TvScreen::COOKIE, $screen->token)
            ->test(Screen::class, ['screen' => $screen])
            ->call('$refresh')
            ->assertOk();
    }

    // ---- The room page (phone) --------------------------------------------

    public function test_host_sees_the_tv_button_and_pairs_from_the_room(): void
    {
        $room = $this->fullRoom();
        $screen = $this->screenWithCode();

        Livewire::actingAs($this->host)
            ->test(Show::class, ['room' => $room])
            ->assertSeeHtml('room-tv-btn')
            ->set('tvCode', $screen->code)
            ->call('pairTv')
            ->assertHasNoErrors()
            ->assertSee('TV 1 is showing this room');

        $this->assertSame($room->id, $screen->fresh()->room_id);
    }

    public function test_wrong_code_in_the_room_shows_an_error(): void
    {
        $room = $this->fullRoom();

        Livewire::actingAs($this->host)
            ->test(Show::class, ['room' => $room])
            ->set('tvCode', 'ZZZZZZ')
            ->call('pairTv')
            ->assertHasErrors('tvCode');
    }

    public function test_other_players_do_not_see_the_tv_button(): void
    {
        $room = $this->fullRoom();

        Livewire::actingAs($this->friend)
            ->test(Show::class, ['room' => $room])
            ->assertDontSeeHtml('room-tv-btn');
    }

    public function test_old_screens_are_pruned(): void
    {
        $old = TvScreen::create();
        $old->forceFill(['last_seen_at' => now()->subDays(31)])->save();
        $fresh = TvScreen::create();

        $this->artisan('model:prune', ['--model' => TvScreen::class]);

        $this->assertModelMissing($old);
        $this->assertModelExists($fresh);
    }
}
