<?php

namespace App\Game\Repositories;

use App\Game\Contracts\ItemSerialRepository;
use Illuminate\Database\DatabaseManager;
use RuntimeException;

/**
 * Reserves Interweb 97d+99i item serials through the server's PostgreSQL function.
 */
final readonly class Postgres97d99iItemSerialRepository implements ItemSerialRepository
{
    /**
     * Creates the repository with the configured game database manager.
     */
    public function __construct(
        private DatabaseManager $database,
    ) {}

    /**
     * Calls public."WZ_GetItemSerial"() and validates its single integer result.
     *
     * The game and the website draw from one sequence, so a rolled-back number is never reused.
     */
    public function nextSerial(): int
    {
        $row = $this->database
            ->connection('game')
            ->selectOne('SELECT public."WZ_GetItemSerial"() AS serial');
        $serial = isset($row->serial)
            ? (int) $row->serial
            : -1;

        if ($serial < 1) {
            throw new RuntimeException('The game server did not reserve a valid item serial.');
        }

        return $serial;
    }
}
