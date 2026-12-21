<?php

namespace App\Console\Commands;

use App\Referrals\Actions\SettleInviteRewards;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('invites:settle')]
#[Description('Check and pay open welcome bonuses and friend invites')]
/**
 * Runs one idempotent settlement of welcome bonuses and friend invites.
 */
final class SettleFriendInvites extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SettleInviteRewards $settleInviteRewards): int
    {
        $summary = $settleInviteRewards->handle();
        $this->info(sprintf(
            'Checked %d rewards: %d paid, %d rejected, %d failed.',
            $summary->checked,
            $summary->paid,
            $summary->rejected,
            $summary->failed,
        ));

        return $summary->failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
