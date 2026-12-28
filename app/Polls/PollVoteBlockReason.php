<?php

namespace App\Polls;

/**
 * Identifies why a vote was refused, as a stable translation key.
 */
enum PollVoteBlockReason: string
{
    case PollNotActive = 'poll_not_active';
    case AlreadyVoted = 'already_voted';
    case RequirementNotMet = 'requirement_not_met';
    case InvalidOption = 'invalid_option';
}
