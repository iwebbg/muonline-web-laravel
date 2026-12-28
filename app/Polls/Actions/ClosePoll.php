<?php

namespace App\Polls\Actions;

use App\Models\Administrator;
use App\Models\Poll;
use Carbon\CarbonImmutable;

/**
 * Closes one poll now, so it stops accepting votes and shows its results.
 */
final class ClosePoll
{
    /**
     * Records the closing time once; closing a closed poll changes nothing.
     */
    public function execute(Poll $poll, Administrator $administrator): Poll
    {
        Poll::query()
            ->whereKey($poll->getKey())
            ->whereNull('closed_at')
            ->update([
                'closed_at' => CarbonImmutable::now(),
                'updated_by_administrator_id' => $administrator->getKey(),
            ]);

        return $poll->refresh();
    }
}
