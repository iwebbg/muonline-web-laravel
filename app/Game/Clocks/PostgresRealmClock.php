<?php

namespace App\Game\Clocks;

use App\Game\Contracts\RealmClock;
use DateTimeImmutable;
use Illuminate\Database\DatabaseManager;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

/**
 * Reads the authoritative current instant from the PostgreSQL game database.
 */
final readonly class PostgresRealmClock implements RealmClock
{
    /**
     * Creates the clock with the database manager, fallback clock and logger.
     */
    public function __construct(
        private DatabaseManager $database,
        private SystemRealmClock $fallbackClock,
        private LoggerInterface $logger,
    ) {}

    /**
     * Returns the PostgreSQL time as a UTC instant, or the web server time if the database is unreachable.
     */
    public function now(): DateTimeImmutable
    {
        try {
            return $this->databaseNow();
        } catch (Throwable $exception) {
            $this->logger->warning('Falling back to the web server clock because the PostgreSQL clock is unavailable.', [
                'exception_class' => $exception::class,
            ]);

            return $this->fallbackClock->now();
        }
    }

    /**
     * Reads the current timestamp formatted with an explicit UTC offset.
     *
     * @throws Throwable When the game connection or returned timestamp is invalid.
     */
    private function databaseNow(): DateTimeImmutable
    {
        $row = $this->database
            ->connection('game')
            ->selectOne(
                'SELECT to_char(now() AT TIME ZONE \'UTC\', \'YYYY-MM-DD"T"HH24:MI:SS.US"+00:00"\') AS server_now',
            );
        $serverNow = $row?->server_now ?? null;

        if (! is_string($serverNow) || $serverNow === '') {
            throw new RuntimeException('PostgreSQL did not return an authoritative realm timestamp.');
        }

        return new DateTimeImmutable($serverNow);
    }
}
