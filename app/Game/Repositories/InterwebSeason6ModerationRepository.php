<?php

namespace App\Game\Repositories;

use App\Game\GameAccountConnectionState;
use App\Game\GameAccountWriteStatus;
use App\Moderation\Exceptions\ModerationRejected;
use App\Moderation\ModerationAction;
use App\Moderation\ModerationBlockReason;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use stdClass;

/**
 * Moderates the Interweb Season 6 server, where a block may have an end date (bloc_expire, in UTC).
 *
 * The website's role may write the block but not its end date. A block that would end by itself, or that stays in
 * force through its date, is therefore refused instead of being reported as done.
 */
final readonly class InterwebSeason6ModerationRepository extends SqlServerMuEmuSeason6ModerationRepository
{
    /**
     * Locks MEMB_STAT before Character, the order every other write to this server uses.
     *
     * @throws ModerationRejected When the character is missing or its account is not offline.
     */
    protected function lockedOfflineCharacter(ConnectionInterface $connection, string $characterName): stdClass
    {
        $accountId = $connection
            ->table('Character')
            ->where('Name', $characterName)
            ->value('AccountID');

        if ($accountId === null) {
            throw new ModerationRejected(ModerationBlockReason::TargetNotFound, 404);
        }

        $connectStatus = GameAccountConnectionState::lockedConnectStatus($connection, (string) $accountId);

        if (GameAccountWriteStatus::blocksWrites($connectStatus)) {
            throw new ModerationRejected(ModerationBlockReason::TargetOnline);
        }

        $character = $connection
            ->table('Character')
            ->where('Name', $characterName)
            ->where('AccountID', $accountId)
            ->lockForUpdate()
            ->first(['Name', 'AccountID', 'CtlCode', 'bloc_expire']);

        if (! $character instanceof stdClass) {
            throw new ModerationRejected(ModerationBlockReason::TargetNotFound, 404);
        }

        return $character;
    }

    /**
     * Returns the end date of an account's block.
     *
     * @return list<string>
     */
    protected function additionalAccountColumns(): array
    {
        return ['bloc_expire'];
    }

    /**
     * Returns the end date of a character's block.
     *
     * @return list<string>
     */
    protected function additionalCharacterColumns(): array
    {
        return ['characters.bloc_expire'];
    }

    /**
     * Reports whether the account may not sign in now: it has the code and its end date, if any, has not passed.
     */
    protected function accountIsBlocked(stdClass $row, int $controlCode): bool
    {
        return $controlCode === 1
            && ($row->bloc_expire === null || $this->endsInFuture($row->bloc_expire));
    }

    /**
     * Reports whether the character may not enter now: either the code or an open end date is enough.
     */
    protected function characterIsBlocked(stdClass $row, int $controlCode): bool
    {
        return $controlCode === 1 || $this->endsInFuture($row->bloc_expire);
    }

    /**
     * Refuses to block an account that has an end date, because the block would end with it.
     */
    protected function assertAccountBlockCanChange(stdClass $account, ModerationAction $action): void
    {
        if ($action->blockedState() && $account->bloc_expire !== null) {
            throw new ModerationRejected(ModerationBlockReason::TimedBlock, 409);
        }
    }

    /**
     * Refuses to restore a character whose end date still keeps it out of the game.
     */
    protected function assertCharacterBlockCanChange(stdClass $character, ModerationAction $action): void
    {
        if (! $action->blockedState() && $this->endsInFuture($character->bloc_expire)) {
            throw new ModerationRejected(ModerationBlockReason::TimedBlock, 409);
        }
    }

    /**
     * Reports whether a stored UTC date has not passed yet.
     */
    private function endsInFuture(?string $storedDate): bool
    {
        return $storedDate !== null && Carbon::parse($storedDate, 'UTC')->isFuture();
    }
}
