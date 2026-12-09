<?php

declare(strict_types=1);
use App\Game\Contracts\NativeCreditsRepository;
use Illuminate\Contracts\Console\Kernel;

/**
 * Applies one credit change from a separate OS process so two requests really overlap.
 *
 * Usage: credit-worker.php <account> <delta> <unix-start-time-with-microseconds>
 */
require dirname(__DIR__, 2).'/integration-interweb-bootstrap.php';

$application = require dirname(__DIR__, 3).'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$repository = $application->make(NativeCreditsRepository::class);
$repository->balance($argv[1]);

while (microtime(true) < (float) $argv[3]) {
    usleep(1_000);
}

$repository->apply($argv[1], (int) $argv[2]);
