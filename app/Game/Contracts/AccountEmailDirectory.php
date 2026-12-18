<?php

namespace App\Game\Contracts;

use App\Marketing\MarketingAudienceMember;

/**
 * Lists the registered email addresses of active game accounts.
 */
interface AccountEmailDirectory
{
    /**
     * Passes active accounts with an email address to the callback in stable chunks.
     *
     * Blocked accounts, including those still waiting for email activation, are skipped.
     *
     * @param  callable(list<MarketingAudienceMember>): void  $callback
     */
    public function eachActiveAccount(int $chunkSize, callable $callback): void;

    /**
     * Counts the active accounts with an email address, before duplicates are removed.
     */
    public function countActiveAccounts(): int;
}
