<?php

namespace App\Game\Repositories;

use App\Game\Contracts\AccountEmailDirectory;
use App\Marketing\MarketingAudienceMember;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use stdClass;

/**
 * Reads account email addresses from MEMB_INFO, which every supported version shares.
 */
final readonly class SqlServerAccountEmailDirectory implements AccountEmailDirectory
{
    /**
     * Creates the directory with Laravel's game connection manager.
     */
    public function __construct(
        private DatabaseManager $database,
    ) {}

    /**
     * Passes unblocked accounts with a non-empty address in account order.
     *
     * @param  callable(list<MarketingAudienceMember>): void  $callback
     */
    public function eachActiveAccount(int $chunkSize, callable $callback): void
    {
        $this->activeAccountsQuery()
            ->select(['memb___id', 'mail_addr'])
            ->chunkById(
                $chunkSize,
                function (Collection $rows) use ($callback): void {
                    $members = [];

                    foreach ($rows as $row) {
                        if (! $row instanceof stdClass) {
                            continue;
                        }

                        $members[] = new MarketingAudienceMember(
                            accountId: trim((string) $row->memb___id),
                            email: trim((string) $row->mail_addr),
                        );
                    }

                    $callback($members);
                },
                'memb___id',
            );
    }

    /**
     * Counts unblocked accounts with a non-empty address.
     */
    public function countActiveAccounts(): int
    {
        return $this->activeAccountsQuery()->count();
    }

    /**
     * Selects unblocked accounts that registered an email address.
     */
    private function activeAccountsQuery(): Builder
    {
        return $this->database
            ->connection('game')
            ->table('MEMB_INFO')
            ->where('bloc_code', '0')
            ->whereNotNull('mail_addr')
            ->where('mail_addr', '<>', '');
    }
}
