<?php

namespace App\Game\Repositories;

use App\Game\Contracts\AccountEmailDirectory;
use App\Marketing\MarketingAudienceMember;

/**
 * Stands in for the account directory while the website shows demonstration data.
 */
final readonly class EmptyAccountEmailDirectory implements AccountEmailDirectory
{
    /**
     * Passes nothing, because demonstration data has no real players to email.
     *
     * @param  callable(list<MarketingAudienceMember>): void  $callback
     */
    public function eachActiveAccount(int $chunkSize, callable $callback): void {}

    /**
     * Reports no accounts, because demonstration data has no real players.
     */
    public function countActiveAccounts(): int
    {
        return 0;
    }
}
