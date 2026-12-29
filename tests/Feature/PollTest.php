<?php

namespace Tests\Feature;

use App\Admin\Authorization\AdministratorPermission;
use App\Auth\GameAccount;
use App\Models\Administrator;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Polls\PollRequirementType;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies account polls: one final vote per account, the character requirement, closing and results.
 */
final class PollTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Provides a read-only game database with characters of different levels and resets.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $database = $this->app->make(DatabaseManager::class);
        $database->purge('game');
        $connection = $database->connection('game');
        $connection->statement('CREATE TABLE MEMB_STAT (memb___id TEXT PRIMARY KEY, ConnectStat INTEGER NULL)');
        $connection->statement('CREATE TABLE Character (AccountID TEXT NOT NULL, Name TEXT PRIMARY KEY, cLevel INTEGER NULL, LevelUpPoint INTEGER NULL, Class INTEGER NULL, Strength INTEGER NULL, Dexterity INTEGER NULL, Vitality INTEGER NULL, Energy INTEGER NULL, Money INTEGER NULL, MapNumber INTEGER NULL, Resets INTEGER NOT NULL, GrandResets INTEGER NOT NULL, IsVip INTEGER NOT NULL DEFAULT 0, VipExpirationTime INTEGER NOT NULL DEFAULT 0)');
        $connection->table('Character')->insert([
            $this->characterRecord('veteran', 'VeteranKnight', level: 400, resets: 20),
            $this->characterRecord('rookie', 'RookieElf', level: 50, resets: 0),
            $this->characterRecord('rookie', 'RookieWizard', level: 120, resets: 0),
        ]);
    }

    /**
     * Confirms an account votes once; the second vote is refused and changes nothing.
     */
    public function test_account_can_vote_only_once(): void
    {
        $poll = Poll::factory()->withOptions(['Yes', 'No'])->create();
        [$yes, $no] = $poll->options->all();

        $this->actingAs($this->account('veteran'))
            ->from('/')
            ->post(route('polls.votes.store', $poll), ['poll_option_id' => $yes->getKey()])
            ->assertRedirect('/')
            ->assertSessionHas('pollStatus', 'Thank you. Your vote has been recorded.');
        $this->from('/')
            ->post(route('polls.votes.store', $poll), ['poll_option_id' => $no->getKey()])
            ->assertRedirect('/')
            ->assertSessionHasErrors(['poll' => 'Your account has already voted in this poll.']);

        $vote = PollVote::query()->sole();
        $this->assertSame('veteran', $vote->account_id);
        $this->assertSame($yes->getKey(), $vote->poll_option_id);
    }

    /**
     * Confirms the unique poll_id + account_id index refuses a second row even without the checks.
     */
    public function test_database_refuses_a_second_vote_from_the_same_account(): void
    {
        $poll = Poll::factory()->withOptions(['Yes', 'No'])->create();
        [$yes, $no] = $poll->options->all();
        PollVote::query()->create(['poll_id' => $poll->getKey(), 'poll_option_id' => $yes->getKey(), 'account_id' => 'veteran']);

        $this->expectException(UniqueConstraintViolationException::class);

        PollVote::query()->create(['poll_id' => $poll->getKey(), 'poll_option_id' => $no->getKey(), 'account_id' => 'veteran']);
    }

    /**
     * Confirms an account whose characters are below the minimum level is refused.
     */
    public function test_vote_below_minimum_level_is_refused(): void
    {
        $poll = Poll::factory()
            ->requiring(PollRequirementType::Level, 150)
            ->withOptions(['Yes', 'No'])
            ->create();

        $this->actingAs($this->account('rookie'))
            ->from('/')
            ->post(route('polls.votes.store', $poll), ['poll_option_id' => $poll->options->first()->getKey()])
            ->assertSessionHasErrors(['poll' => 'None of your characters meets the requirement of this poll.']);

        $this->assertDatabaseCount('poll_votes', 0);
    }

    /**
     * Confirms one character reaching the minimum is enough, for levels and for resets.
     */
    public function test_one_qualifying_character_is_enough(): void
    {
        $levelPoll = Poll::factory()->requiring(PollRequirementType::Level, 100)->withOptions()->create();
        $resetsPoll = Poll::factory()->requiring(PollRequirementType::Resets, 1)->withOptions()->create();
        $this->actingAs($this->account('rookie'));

        $this->post(route('polls.votes.store', $levelPoll), ['poll_option_id' => $levelPoll->options->first()->getKey()])
            ->assertSessionHasNoErrors();
        $this->post(route('polls.votes.store', $resetsPoll), ['poll_option_id' => $resetsPoll->options->first()->getKey()])
            ->assertSessionHasErrors(['poll' => 'None of your characters meets the requirement of this poll.']);

        $this->assertSame(1, PollVote::query()->where('poll_id', $levelPoll->getKey())->count());
        $this->assertSame(0, PollVote::query()->where('poll_id', $resetsPoll->getKey())->count());
    }

    /**
     * Confirms a poll closed by an administrator, an ended poll and a future poll refuse votes.
     */
    public function test_vote_outside_the_open_window_is_refused(): void
    {
        $closedPoll = Poll::factory()->closed()->withOptions()->create();
        $endedPoll = Poll::factory()->withOptions()->create(['starts_at' => now()->subWeek(), 'ends_at' => now()->subMinute()]);
        $futurePoll = Poll::factory()->withOptions()->create(['starts_at' => now()->addDay(), 'ends_at' => now()->addWeek()]);
        $this->actingAs($this->account('veteran'));

        foreach ([$closedPoll, $endedPoll, $futurePoll] as $poll) {
            $this->post(route('polls.votes.store', $poll), ['poll_option_id' => $poll->options->first()->getKey()])
                ->assertSessionHasErrors(['poll' => 'This poll is not open for voting.']);
        }

        $this->assertDatabaseCount('poll_votes', 0);
    }

    /**
     * Confirms an answer from another poll is refused.
     */
    public function test_answer_of_another_poll_is_refused(): void
    {
        $poll = Poll::factory()->withOptions()->create();
        $otherOption = PollOption::factory()->create();

        $this->actingAs($this->account('veteran'))
            ->post(route('polls.votes.store', $poll), ['poll_option_id' => $otherOption->getKey()])
            ->assertSessionHasErrors(['poll' => 'Choose one of the answers of this poll.']);

        $this->assertDatabaseCount('poll_votes', 0);
    }

    /**
     * Confirms a guest cannot vote and is sent to sign in.
     */
    public function test_guest_cannot_vote(): void
    {
        $poll = Poll::factory()->withOptions()->create();

        $this->post(route('polls.votes.store', $poll), ['poll_option_id' => $poll->options->first()->getKey()])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('poll_votes', 0);
    }

    /**
     * Confirms players see no counts while the poll is open, and see them after it closes.
     */
    public function test_results_are_hidden_from_players_until_the_poll_closes(): void
    {
        $poll = Poll::factory()->withOptions(['Castle Siege on Saturday', 'Castle Siege on Sunday'])->create([
            'question_en' => 'When should Castle Siege run?',
        ]);
        [$saturday, $sunday] = $poll->options->all();
        $this->castVotes($saturday, ['alpha', 'bravo', 'charlie']);
        $this->castVotes($sunday, ['delta']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('When should Castle Siege run?')
            ->assertSee('Sign in to vote')
            ->assertDontSee('75%')
            ->assertDontSee('4 votes in total');
        $this->actingAs($this->account('veteran'))
            ->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('When should Castle Siege run?')
            ->assertSee('name="poll_option_id"', false)
            ->assertDontSee('4 votes in total');

        $poll->update(['closed_at' => now()]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Voting has ended')
            ->assertSee('75% · 3')
            ->assertSee('25% · 1')
            ->assertSee('4 votes in total')
            ->assertDontSee('name="poll_option_id"', false);
    }

    /**
     * Confirms the administrator results page counts every answer and the total.
     */
    public function test_admin_results_count_votes_per_answer(): void
    {
        $poll = Poll::factory()->withOptions(['Red', 'Green', 'Blue'])->create();
        [$red, $green, $blue] = $poll->options->all();
        $this->castVotes($red, ['alpha', 'bravo']);
        $this->castVotes($blue, ['charlie', 'delta', 'echo']);
        $administrator = Administrator::factory()->gameMaster([AdministratorPermission::ManageContent])->create();

        $response = $this->actingAs($administrator, 'admin')
            ->get(route('admin.polls.results', $poll));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('data-poll-option-votes="'.$red->getKey().'">2<', $html);
        $this->assertStringContainsString('data-poll-option-votes="'.$green->getKey().'">0<', $html);
        $this->assertStringContainsString('data-poll-option-votes="'.$blue->getKey().'">3<', $html);
        $this->assertStringContainsString('data-poll-total>5<', $html);
    }

    /**
     * Confirms an administrator creates a poll with its answers, then closes it.
     */
    public function test_admin_creates_and_closes_a_poll(): void
    {
        $administrator = Administrator::factory()->gameMaster([AdministratorPermission::ManageContent])->create();

        $this->actingAs($administrator, 'admin')
            ->post(route('admin.polls.store'), [
                'question_en' => 'Which event next?',
                'question_bg' => 'Кое събитие следва?',
                'options' => [
                    ['label_en' => 'Blood Castle', 'label_bg' => 'Кървав замък'],
                    ['label_en' => '', 'label_bg' => ''],
                    ['label_en' => 'Devil Square', 'label_bg' => ''],
                ],
                'starts_at' => now()->subHour()->setTimezone(config('game.content_timezone'))->format('Y-m-d\TH:i'),
                'ends_at' => now()->addDay()->setTimezone(config('game.content_timezone'))->format('Y-m-d\TH:i'),
                'requirement_type' => 'resets',
                'requirement_value' => 5,
            ])
            ->assertSessionHasNoErrors();

        $poll = Poll::query()->sole();
        $this->assertSame(PollRequirementType::Resets, $poll->requirement_type);
        $this->assertSame(5, $poll->requirement_value);
        $this->assertSame(['Blood Castle', 'Devil Square'], $poll->options->pluck('label_en')->all());
        $this->assertSame([1, 2], $poll->options->pluck('position')->all());
        $this->assertNull($poll->options->last()->label_bg);

        $this->post(route('admin.polls.close', $poll))->assertSessionHasNoErrors();

        $this->assertNotNull($poll->refresh()->closed_at);
        $this->put(route('admin.polls.update', $poll), $this->pollPayload())
            ->assertSessionHasErrors(['poll' => 'This poll is closed and can no longer be edited.']);
    }

    /**
     * Confirms a poll needs two to six answers and an end after its start.
     */
    public function test_admin_poll_validation(): void
    {
        $administrator = Administrator::factory()->gameMaster([AdministratorPermission::ManageContent])->create();
        $this->actingAs($administrator, 'admin');

        $this->post(route('admin.polls.store'), [...$this->pollPayload(), 'options' => [['label_en' => 'Only one']]])
            ->assertSessionHasErrors(['options' => 'Add at least two answers.']);
        $this->post(route('admin.polls.store'), [
            ...$this->pollPayload(),
            'options' => array_fill(0, 7, ['label_en' => 'Answer']),
        ])->assertSessionHasErrors('options');
        $this->post(route('admin.polls.store'), [...$this->pollPayload(), 'ends_at' => '2026-01-01T00:00'])
            ->assertSessionHasErrors('ends_at');

        $this->assertDatabaseCount('polls', 0);
    }

    /**
     * Confirms answers of a voted poll can be reworded but not added or removed.
     */
    public function test_admin_cannot_change_answers_after_votes(): void
    {
        $administrator = Administrator::factory()->gameMaster([AdministratorPermission::ManageContent])->create();
        $poll = Poll::factory()->withOptions(['Yes', 'No'])->create();
        $this->castVotes($poll->options->first(), ['alpha']);
        $this->actingAs($administrator, 'admin');

        $this->put(route('admin.polls.update', $poll), [
            ...$this->pollPayload(),
            'options' => [['label_en' => 'Yes'], ['label_en' => 'No'], ['label_en' => 'Maybe']],
        ])->assertSessionHasErrors(['options' => 'This poll already has votes: keep the same number of answers.']);
        $this->put(route('admin.polls.update', $poll), [
            ...$this->pollPayload(),
            'options' => [['label_en' => 'Yes, please'], ['label_en' => 'No']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Yes, please', 'No'], $poll->refresh()->options->pluck('label_en')->all());
        $this->assertSame($poll->options->first()->getKey(), PollVote::query()->sole()->poll_option_id);
    }

    /**
     * Confirms an administrator deletes a voted poll with its answers and votes, leaving other polls intact.
     */
    public function test_admin_deletes_a_poll_with_its_answers_and_votes(): void
    {
        $administrator = Administrator::factory()->gameMaster([AdministratorPermission::ManageContent])->create();
        $mistake = Poll::factory()->withOptions(['Yes', 'No'])->create();
        $kept = Poll::factory()->withOptions(['Red', 'Blue'])->create();
        $this->castVotes($mistake->options->first(), ['alpha', 'bravo']);
        $this->castVotes($kept->options->first(), ['alpha']);
        $this->actingAs($administrator, 'admin');

        $this->get(route('admin.polls.index'))
            ->assertOk()
            ->assertSee('action="'.route('admin.polls.destroy', $mistake).'"', false);
        $this->get(route('admin.polls.edit', $mistake))
            ->assertOk()
            ->assertSee(__('ui.admin.poll_delete'));

        $this->delete(route('admin.polls.destroy', $mistake))
            ->assertRedirect(route('admin.polls.index'))
            ->assertSessionHas('status', __('ui.admin.poll_deleted'));

        $this->assertModelMissing($mistake);
        $this->assertSame(0, PollOption::query()->where('poll_id', $mistake->getKey())->count());
        $this->assertSame(0, PollVote::query()->where('poll_id', $mistake->getKey())->count());
        $this->assertModelExists($kept);
        $this->assertSame(1, PollVote::query()->where('poll_id', $kept->getKey())->count());
    }

    /**
     * Confirms an administrator without content permission cannot delete a poll.
     */
    public function test_admin_without_content_permission_cannot_delete_a_poll(): void
    {
        $administrator = Administrator::factory()->gameMaster([AdministratorPermission::ManageEconomy])->create();
        $poll = Poll::factory()->withOptions(['Yes', 'No'])->create();

        $this->actingAs($administrator, 'admin')
            ->delete(route('admin.polls.destroy', $poll))
            ->assertForbidden();

        $this->assertModelExists($poll);
    }

    /**
     * Confirms administrators without content permission cannot manage polls.
     */
    public function test_admin_without_content_permission_is_forbidden(): void
    {
        $administrator = Administrator::factory()->gameMaster([AdministratorPermission::ManageEconomy])->create();

        $this->actingAs($administrator, 'admin')
            ->get(route('admin.polls.index'))
            ->assertForbidden();
    }

    /**
     * Stores one vote per account for an answer.
     *
     * @param  list<string>  $accountIds
     */
    private function castVotes(PollOption $option, array $accountIds): void
    {
        foreach ($accountIds as $accountId) {
            PollVote::query()->create([
                'poll_id' => $option->poll_id,
                'poll_option_id' => $option->getKey(),
                'account_id' => $accountId,
            ]);
        }
    }

    /**
     * Returns a valid poll form submission.
     *
     * @return array<string, mixed>
     */
    private function pollPayload(): array
    {
        return [
            'question_en' => 'Do you like the new map?',
            'question_bg' => '',
            'options' => [['label_en' => 'Yes'], ['label_en' => 'No']],
            'starts_at' => now()->subHour()->setTimezone(config('game.content_timezone'))->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDay()->setTimezone(config('game.content_timezone'))->format('Y-m-d\TH:i'),
            'requirement_type' => 'level',
            'requirement_value' => 1,
        ];
    }

    /**
     * Builds one signed-in game account.
     */
    private function account(string $username): GameAccount
    {
        return new GameAccount(
            guid: 1,
            username: $username,
            displayName: 'Poll Player',
            email: null,
            blocked: false,
            vip: false,
            password: 'secret1',
        );
    }

    /**
     * Builds one portable Character table row.
     *
     * @return array<string, int|string>
     */
    private function characterRecord(string $accountId, string $name, int $level, int $resets): array
    {
        return [
            'AccountID' => $accountId,
            'Name' => $name,
            'cLevel' => $level,
            'LevelUpPoint' => 0,
            'Class' => 0,
            'Strength' => 20,
            'Dexterity' => 20,
            'Vitality' => 20,
            'Energy' => 20,
            'Money' => 0,
            'MapNumber' => 0,
            'Resets' => $resets,
            'GrandResets' => 0,
        ];
    }
}
