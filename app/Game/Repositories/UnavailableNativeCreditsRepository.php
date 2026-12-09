<?php

namespace App\Game\Repositories;

use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Data\NativeCreditsChange;
use LogicException;

/**
 * Stands in for profiles whose Credits live only in the website's own wallet.
 */
final class UnavailableNativeCreditsRepository implements NativeCreditsRepository
{
    /**
     * Rejects reads because this profile has no game-owned Credits balance.
     */
    public function balance(string $accountId): int
    {
        throw new LogicException('The active game profile does not store Credits in the game database.');
    }

    /**
     * Rejects writes because this profile has no game-owned Credits balance.
     */
    public function apply(string $accountId, int $delta): NativeCreditsChange
    {
        throw new LogicException('The active game profile does not store Credits in the game database.');
    }
}
