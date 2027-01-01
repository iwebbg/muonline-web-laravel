<?php

declare(strict_types=1);
use App\Economy\NativeAccountMutation;
use App\Economy\NativeCurrency;
use App\Economy\NativePurchaseKind;
use App\Game\Contracts\NativeAccountServiceRepository;
use App\Game\Contracts\NativeCreditsRepository;
use Illuminate\Contracts\Console\Kernel;

/**
 * Settles one coin exchange from a separate OS process so two requests with one key really overlap.
 *
 * Usage: coin-exchange-worker.php <account> <coins> <credits> <operation-key> <unix-start-time-with-microseconds>
 * Prints "replayed" or "settled".
 */
require dirname(__DIR__, 2).'/integration-interweb-s6-bootstrap.php';

$application = require dirname(__DIR__, 3).'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();
$application->make(NativeCreditsRepository::class)->balance($argv[1]);
$repository = $application->make(NativeAccountServiceRepository::class);
$mutation = new NativeAccountMutation(
    kind: NativePurchaseKind::CurrencyExchange,
    currency: NativeCurrency::WCoinC,
    amount: (int) $argv[2],
);

while (microtime(true) < (float) $argv[5]) {
    usleep(1_000);
}

$exchange = $repository->settle($argv[1], $mutation, (int) $argv[3], $argv[4]);

echo $exchange->replayed ? 'replayed' : 'settled';
