<?php

namespace Database\Seeders;

use App\Models\GameServer;
use App\Servers\CurrentGameServer;
use Illuminate\Database\Seeder;

/**
 * Creates one editable current server from the selected game profile.
 */
final class GameServerSeeder extends Seeder
{
    /**
     * Seeds idempotent server-directory examples for a fresh installation.
     */
    public function run(CurrentGameServer $currentGameServer): void
    {
        GameServer::query()->firstOrCreate(
            ['is_current' => true],
            $currentGameServer->profileDefaults(),
        );
    }
}
