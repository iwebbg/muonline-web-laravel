<?php

namespace App\Polls;

/**
 * Identifies whether a poll has not started, is open for votes or is closed.
 */
enum PollState: string
{
    case Scheduled = 'scheduled';
    case Active = 'active';
    case Closed = 'closed';
}
