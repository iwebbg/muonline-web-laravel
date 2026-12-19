<?php

namespace App\Game;

use Illuminate\Database\ConnectionInterface;

/**
 * Reads the account-level VIP used by the MuEMU Season 6 and MUDevs Season 21 schemas.
 */
final class AccountVipStatus
{
    /**
     * Reports whether the account has a VIP level whose end date has not passed.
     *
     * Follows WZ_GetAccountLevel: the VIP ends only after its end date. The game database clock
     * decides, because the stored date has no time zone.
     *
     * @param  bool  $lockAccount  Locks the account row, so a write decides by the state it commits with.
     */
    public static function isActive(
        ConnectionInterface $connection,
        string $accountId,
        bool $lockAccount = false,
    ): bool {
        $accountQuery = $connection
            ->table('MEMB_INFO')
            ->where('memb___id', $accountId)
            ->selectRaw(
                'CASE WHEN AccountLevel > 0 AND AccountExpireDate >= CURRENT_TIMESTAMP '
                .'THEN 1 ELSE 0 END as vip_active',
            );

        if ($lockAccount) {
            $accountQuery->lockForUpdate();
        }

        return (int) ($accountQuery->first()->vip_active ?? 0) === 1;
    }
}
