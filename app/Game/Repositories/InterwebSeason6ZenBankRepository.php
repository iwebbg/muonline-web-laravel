<?php

namespace App\Game\Repositories;

use App\Game\Contracts\ZenBankRepository;
use App\Game\GameAccountConnectionState;
use App\Game\GameAccountWriteStatus;
use App\ZenBank\Exceptions\ZenBankRejected;
use App\ZenBank\ZenBankBlockReason;
use App\ZenBank\ZenProjectionResult;
use Illuminate\Database\DatabaseManager;
use InvalidArgumentException;
use stdClass;

/**
 * Moves Zen in and out of the open vault of the Interweb Season 6 server, which is always the row in "Warehouse".
 */
final readonly class InterwebSeason6ZenBankRepository implements ZenBankRepository
{
    /** The most Zen the server keeps in a vault. */
    private const int MAXIMUM_ZEN = 2_000_000_000;

    /**
     * Creates the repository with the configured game database manager.
     */
    public function __construct(private DatabaseManager $database) {}

    /**
     * Returns the Zen of the open vault, or null when the account has never opened one.
     */
    public function currentBalance(string $accountId): ?int
    {
        $warehouse = $this->database
            ->connection('game')
            ->table('Warehouse')
            ->where('AccountID', $accountId)
            ->first(['Money']);

        return $warehouse instanceof stdClass ? (int) $warehouse->Money : null;
    }

    /**
     * Applies or recognizes one exact change of the vault's Zen while the account is offline.
     *
     * @throws ZenBankRejected When the account is not offline or has no vault.
     */
    public function project(
        string $accountId,
        int $expectedBalance,
        int $resultingBalance,
    ): ZenProjectionResult {
        if ($resultingBalance < 0 || $resultingBalance > self::MAXIMUM_ZEN) {
            throw new InvalidArgumentException('The resulting Zen is outside the range of a vault.');
        }

        $connection = $this->database->connection('game');

        return $connection->transaction(function () use (
            $connection,
            $accountId,
            $expectedBalance,
            $resultingBalance,
        ): ZenProjectionResult {
            $connectStatus = GameAccountConnectionState::lockedConnectStatus($connection, $accountId);

            if (GameAccountWriteStatus::blocksWrites($connectStatus)) {
                throw new ZenBankRejected(ZenBankBlockReason::CharacterOnline);
            }

            $warehouse = $connection
                ->table('Warehouse')
                ->where('AccountID', $accountId)
                ->lockForUpdate()
                ->first(['Money']);

            if (! $warehouse instanceof stdClass) {
                throw new ZenBankRejected(ZenBankBlockReason::WarehouseNotFound);
            }

            $currentBalance = (int) $warehouse->Money;

            if ($currentBalance === $resultingBalance) {
                return ZenProjectionResult::AlreadyApplied;
            }

            if ($currentBalance !== $expectedBalance) {
                return ZenProjectionResult::Conflict;
            }

            $connection
                ->table('Warehouse')
                ->where('AccountID', $accountId)
                ->update(['Money' => $resultingBalance]);

            return ZenProjectionResult::Applied;
        }, attempts: 3);
    }
}
