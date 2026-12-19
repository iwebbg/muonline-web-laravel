<?php

declare(strict_types=1);
use App\CharacterServices\Actions\ExecuteCharacterService;
use Illuminate\Contracts\Console\Kernel;

/**
 * Sends one class-change purchase from a separate OS process so a double click really overlaps.
 *
 * Usage: class-change-worker.php <account> <character> <family> <idempotency-key> <unix-start-time-with-microseconds>
 */
require dirname(__DIR__, 2).'/integration-interweb-bootstrap.php';

$application = require dirname(__DIR__, 3).'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();
config()->set('game.writes_enabled', true);
config()->set('database.connections.game.readonly', false);
// The array store is private to one process; the request lock needs a shared one, as in production.
config()->set('cache.default', 'file');

$service = $application->make(ExecuteCharacterService::class);

while (microtime(true) < (float) $argv[5]) {
    usleep(1_000);
}

$service->changeClass($argv[1], $argv[2], $argv[3], $argv[4]);
