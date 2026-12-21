<?php

namespace App\Referrals;

/**
 * Identifies what a pending welcome bonus or invite is still waiting for.
 */
enum InviteWaitReason: string
{
    case Email = 'email';
    case Progress = 'progress';
    case AccountAge = 'account_age';
    case DailyLimit = 'daily_limit';
}
