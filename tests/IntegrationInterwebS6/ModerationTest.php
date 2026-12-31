<?php

namespace Tests\IntegrationInterwebS6;

use App\Game\Contracts\ModerationRepository;
use App\Moderation\Exceptions\ModerationRejected;
use App\Moderation\ModerationAction;
use App\Moderation\ModerationBlockReason;
use App\Moderation\ModerationTarget;
use Illuminate\Support\Facades\DB;

/**
 * Proves account and character blocks, including the server's own blocks with an end date.
 */
final class ModerationTest extends TestCase
{
    /**
     * Opens the game connection for writes and seeds one account with one character.
     */
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.game.readonly', false);
        DB::purge('game');
        $this->cleanGameTables();
        $this->seedAccount('Owner01', 'x');
        $this->seedRow('Character', ['AccountID' => 'Owner01', 'Name' => 'HeroOne', 'Class' => 0]);
    }

    /**
     * Confirms searches ignore letter case for accounts, characters and the account of a character.
     */
    public function test_searches_ignore_letter_case(): void
    {
        $repository = $this->repository();

        $this->assertSame(['Owner01'], $this->identifiers($repository->searchAccounts('OWNER', 10)));
        $this->assertSame(['Owner01'], $this->identifiers($repository->searchAccountGroups('heroone', 10)));
        $this->assertSame(['HeroOne'], $this->identifiers($repository->searchCharacters('HEROO', 10)));
        $this->assertSame(['HeroOne'], $this->identifiers($repository->searchCharacters('owner', 10)));
        $this->assertSame([], $repository->searchCharacters('nobody', 10));
    }

    /**
     * Confirms an account and a character can be blocked and restored.
     */
    public function test_account_and_character_are_blocked_and_restored(): void
    {
        $repository = $this->repository();

        $repository->moderateAccount('Owner01', ModerationAction::Block);
        $repository->moderateCharacter('HeroOne', ModerationAction::Block);
        $this->assertTrue($repository->searchAccounts(null, 10)[0]->blocked);
        $this->assertTrue($repository->charactersForAccounts(['Owner01'])[0]->blocked);

        $repository->moderateAccount('Owner01', ModerationAction::Unblock);
        $repository->moderateCharacter('HeroOne', ModerationAction::Unblock);
        $this->assertFalse($repository->searchAccounts(null, 10)[0]->blocked);
        $this->assertFalse($repository->charactersForAccounts(['Owner01'])[0]->blocked);
    }

    /**
     * Confirms an ended block is shown as ended, and cannot be renewed because its date cannot be cleared.
     */
    public function test_account_block_with_an_end_date_is_not_reported_as_permanent(): void
    {
        $this->owner()->exec(
            'UPDATE public."MEMB_INFO" SET bloc_code = \'1\', bloc_expire = LOCALTIMESTAMP - interval \'1 minute\'',
        );
        $this->assertFalse($this->repository()->searchAccounts(null, 10)[0]->blocked);
        $this->assertTimedBlock(fn () => $this->repository()->moderateAccount('Owner01', ModerationAction::Block));

        $this->owner()->exec('UPDATE public."MEMB_INFO" SET bloc_expire = LOCALTIMESTAMP + interval \'1 hour\'');
        $this->assertTrue($this->repository()->searchAccounts(null, 10)[0]->blocked);
        $this->repository()->moderateAccount('Owner01', ModerationAction::Unblock);
        $this->assertFalse($this->repository()->searchAccounts(null, 10)[0]->blocked);
    }

    /**
     * Confirms a character kept out by its end date is shown as blocked and is not reported as restored.
     */
    public function test_character_with_an_open_end_date_stays_blocked(): void
    {
        $this->owner()->exec('UPDATE public."Character" SET bloc_expire = LOCALTIMESTAMP + interval \'1 hour\'');

        $this->assertTrue($this->repository()->searchCharacters(null, 10)[0]->blocked);
        $this->assertTimedBlock(fn () => $this->repository()->moderateCharacter('HeroOne', ModerationAction::Unblock));
    }

    /**
     * Confirms an online character and the control codes of Game Masters are left alone.
     */
    public function test_online_characters_and_game_masters_are_refused(): void
    {
        $this->owner()->exec('UPDATE public."Character" SET "CtlCode" = 32');
        $this->assertRefused(
            ModerationBlockReason::UnsupportedControlCode,
            fn () => $this->repository()->moderateCharacter('HeroOne', ModerationAction::Block),
        );

        $this->owner()->exec('UPDATE public."MEMB_STAT" SET "ConnectStat" = 1');
        $this->assertRefused(
            ModerationBlockReason::TargetOnline,
            fn () => $this->repository()->moderateCharacter('HeroOne', ModerationAction::Block),
        );
        $this->assertSame(32, $this->owner()->query('SELECT "CtlCode" FROM public."Character"')->fetchColumn());
    }

    /**
     * Returns the repository the profile binds.
     */
    private function repository(): ModerationRepository
    {
        return $this->app->make(ModerationRepository::class);
    }

    /**
     * Asserts the change is refused because of an end date.
     *
     * @param  callable(): mixed  $change
     */
    private function assertTimedBlock(callable $change): void
    {
        $this->assertRefused(ModerationBlockReason::TimedBlock, $change);
    }

    /**
     * Asserts the change is refused for the given reason.
     *
     * @param  callable(): mixed  $change
     */
    private function assertRefused(ModerationBlockReason $expectedReason, callable $change): void
    {
        try {
            $change();
            $this->fail('The change must be refused.');
        } catch (ModerationRejected $exception) {
            $this->assertSame($expectedReason, $exception->reason);
        }
    }

    /**
     * Returns the identifiers of the found targets.
     *
     * @param  list<ModerationTarget>  $targets
     * @return list<string>
     */
    private function identifiers(array $targets): array
    {
        return array_map(static fn (ModerationTarget $target): string => $target->identifier, $targets);
    }
}
