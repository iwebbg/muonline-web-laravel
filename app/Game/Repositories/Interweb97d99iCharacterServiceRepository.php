<?php

namespace App\Game\Repositories;

use App\CharacterServices\CharacterServiceBlockReason;
use App\CharacterServices\CharacterServiceResult;
use App\CharacterServices\Exceptions\CharacterServiceRejected;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;

/**
 * Applies paid name and class changes to the Interweb 97d+99i PostgreSQL schema.
 *
 * The website writes only the name, the references it may write, or the class. Triggers of the game database
 * move fruit points and event rankings to the new name, and give another class family its own skills, Life and Mana.
 */
final readonly class Interweb97d99iCharacterServiceRepository extends SqlServer97d99iCharacterServiceRepository
{
    private const EQUIPPED_ITEMS_STATE = 'MU001';

    private const UNIQUE_VIOLATION_STATE = '23505';

    /**
     * Renames one character, reporting a name claimed by a concurrent request as taken.
     */
    public function rename(string $accountId, string $currentName, string $newName): CharacterServiceResult
    {
        try {
            return parent::rename($accountId, $currentName, $newName);
        } catch (QueryException $exception) {
            if ($this->sqlState($exception) === self::UNIQUE_VIOLATION_STATE) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::NameTaken);
            }

            throw $exception;
        }
    }

    /**
     * Changes one character's class, reporting the game database's own equipment refusal by its public reason.
     */
    public function changeClass(string $accountId, string $characterName, int $targetClassCode): CharacterServiceResult
    {
        try {
            return parent::changeClass($accountId, $characterName, $targetClassCode);
        } catch (QueryException $exception) {
            if ($this->sqlState($exception) === self::EQUIPPED_ITEMS_STATE) {
                throw new CharacterServiceRejected(CharacterServiceBlockReason::EquippedItems);
            }

            throw $exception;
        }
    }

    /**
     * Moves the options row, refusing a name that still has the options of a deleted character.
     *
     * OptionData has no unique key and the website may not delete from it, so without this check the renamed
     * character would own two rows and could load the key settings of the deleted one.
     *
     * @throws CharacterServiceRejected When an options row already carries the new name.
     */
    protected function updateProfileNameReferences(
        ConnectionInterface $connection,
        string $currentName,
        string $newName,
    ): void {
        $hasLeftoverOptions = $connection->table('OptionData')
            ->where('Name', $newName)
            ->exists();

        if ($hasLeftoverOptions) {
            throw new CharacterServiceRejected(CharacterServiceBlockReason::NameTaken);
        }

        parent::updateProfileNameReferences($connection, $currentName, $newName);
    }

    /**
     * Compares names without case on PostgreSQL, exactly as the unique index on the character name does.
     */
    protected function whereRequestedName(
        ConnectionInterface $connection,
        Builder $query,
        string $newName,
    ): void {
        if ($connection->getDriverName() !== 'pgsql') {
            parent::whereRequestedName($connection, $query, $newName);

            return;
        }

        $query->whereRaw('lower("Name" COLLATE "C") = lower(? COLLATE "C")', [$newName]);
    }

    /**
     * Locks the connection row only when the role may: the server grants its website role no write on MEMB_STAT.
     *
     * PostgreSQL needs UPDATE on at least one column for SELECT ... FOR UPDATE. Without it the state is still read
     * inside the transaction, immediately before the character row is locked.
     */
    protected function canLockConnectionState(ConnectionInterface $connection): bool
    {
        if ($connection->getDriverName() !== 'pgsql') {
            return true;
        }

        return (bool) $connection->scalar(
            'select has_any_column_privilege(\'public."MEMB_STAT"\', \'UPDATE\')',
        );
    }

    /**
     * Returns the five-character SQLSTATE reported by the database.
     */
    private function sqlState(QueryException $exception): string
    {
        return (string) ($exception->errorInfo[0] ?? $exception->getCode());
    }
}
