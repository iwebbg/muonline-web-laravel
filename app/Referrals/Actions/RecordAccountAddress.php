<?php

namespace App\Referrals\Actions;

use App\Models\AccountAddress;
use App\Referrals\AddressFingerprint;

/**
 * Remembers the hashed network of an account for the same-address check.
 */
final class RecordAccountAddress
{
    /**
     * Adds the network once and refreshes its last visit; parallel requests cannot duplicate it.
     */
    public function handle(string $accountId, ?string $ipAddress): void
    {
        $visitedAt = now();

        AccountAddress::query()->upsert(
            [[
                'account_id' => $accountId,
                'ip_hash' => AddressFingerprint::for($ipAddress),
                'last_seen_at' => $visitedAt,
                'created_at' => $visitedAt,
                'updated_at' => $visitedAt,
            ]],
            uniqueBy: ['account_id', 'ip_hash'],
            update: ['last_seen_at', 'updated_at'],
        );
    }
}
