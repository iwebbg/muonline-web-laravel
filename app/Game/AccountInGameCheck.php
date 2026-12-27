<?php

namespace App\Game;

use App\Game\Contracts\OnlineAccountRepository;
use Illuminate\Database\QueryException;

/**
 * Tells account pages whether a player is in the game, so game-touching buttons can be shown as blocked.
 */
final readonly class AccountInGameCheck
{
    /**
     * Creates the check with the version-aware online account reader.
     */
    public function __construct(
        private OnlineAccountRepository $onlineAccountRepository,
    ) {}

    /**
     * Reports whether the account is in the game.
     *
     * This only shapes the page. When the game database cannot be read the
     * buttons stay enabled, and every action checks again on submit before
     * anything moves.
     */
    public function isInGame(string $accountId): bool
    {
        try {
            return $this->onlineAccountRepository->isInGame($accountId);
        } catch (QueryException) {
            return false;
        }
    }
}
