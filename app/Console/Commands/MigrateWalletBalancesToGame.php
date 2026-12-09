<?php

namespace App\Console\Commands;

use App\Economy\AccountCreditsBalanceReader;
use App\Economy\Actions\MigrateWalletBalancesToGameCredits;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('credits:migrate-to-native {--dry-run : Report the balances that would move without writing} {--account= : Move one account only}')]
#[Description('Move website-only Credits into the game MEMB_CREDITS balance (run once after switching)')]
/**
 * Runs the one-time transfer of old website wallet balances into the game's single Credits balance.
 */
final class MigrateWalletBalancesToGame extends Command
{
    /**
     * Executes the transfer and prints a summary, listing every skipped account with its reason.
     */
    public function handle(
        MigrateWalletBalancesToGameCredits $migration,
        AccountCreditsBalanceReader $balanceReader,
    ): int {
        if (! $balanceReader->usesGameBalance()) {
            $this->components->error('The active game profile keeps Credits in the website wallet; nothing to migrate.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $accountOption = $this->option('account');
        $accountId = is_string($accountOption) && $accountOption !== '' ? $accountOption : null;
        $result = $migration->execute($dryRun, $accountId);
        $verb = $dryRun ? 'Would move' : 'Moved';

        $this->components->info(sprintf(
            '%s %d Credits from %d wallets into MEMB_CREDITS.',
            $verb,
            $result['credits'],
            $result['migrated'],
        ));

        foreach ($result['skipped'] as $skippedAccountId => $reason) {
            $this->components->warn(sprintf('Skipped %s: %s', $skippedAccountId, $reason));
        }

        return $result['skipped'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
