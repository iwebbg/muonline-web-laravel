<?php

namespace App\Referrals;

/**
 * Identifies why a welcome bonus or invite will never be paid.
 */
enum InviteRejectionReason: string
{
    case SelfInvite = 'self_invite';
    case SameAddress = 'same_address';
    case DisposableEmail = 'disposable_email';
    case BlockedAccount = 'blocked_account';
    case MissingAccount = 'missing_account';
    case AddressLimit = 'address_limit';
    case ReferrerLimit = 'referrer_limit';
    case Manual = 'manual';
}
