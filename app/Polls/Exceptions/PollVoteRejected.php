<?php

namespace App\Polls\Exceptions;

use App\Polls\PollVoteBlockReason;
use RuntimeException;

/**
 * Reports one refused poll vote to the HTTP boundary.
 */
final class PollVoteRejected extends RuntimeException
{
    /**
     * Creates a rejection carrying its stable localized reason key.
     */
    public function __construct(public readonly PollVoteBlockReason $reason)
    {
        parent::__construct($reason->value);
    }
}
