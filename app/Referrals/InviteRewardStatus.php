<?php

namespace App\Referrals;

/**
 * Identifies how far one welcome bonus or invite has moved towards its payout.
 */
enum InviteRewardStatus: string
{
    case Pending = 'pending';

    /** The amount and the limits are reserved, but the wallet entry is not confirmed yet. */
    case Paying = 'paying';

    case Paid = 'paid';
    case Rejected = 'rejected';

    /**
     * Returns the states that already use up a place in the payout limits.
     *
     * @return list<self>
     */
    public static function reserved(): array
    {
        return [self::Paying, self::Paid];
    }
}
