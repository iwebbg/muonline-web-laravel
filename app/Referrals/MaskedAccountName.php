<?php

namespace App\Referrals;

/**
 * Hides most of an account name, because players also sign in with it.
 */
final class MaskedAccountName
{
    /**
     * Keeps only the first two characters and never reveals the real length.
     */
    public static function mask(string $accountId): string
    {
        return mb_substr($accountId, 0, 2).'***';
    }
}
