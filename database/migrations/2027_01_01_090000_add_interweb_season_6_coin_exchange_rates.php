<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string PROFILE_KEY = 'interweb_season_6';

    /**
     * Adds the coins of the Interweb Season 6 server, closed until an administrator sets their rates.
     */
    public function up(): void
    {
        foreach (['wcoin_c', 'wcoin_p', 'goblin_points'] as $currency) {
            DB::table('game_currency_exchange_rates')->insertOrIgnore([
                'game_profile_key' => self::PROFILE_KEY,
                'currency' => $currency,
                'enabled' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Removes only rates that no administrator has changed, because the others are referenced by their history.
     */
    public function down(): void
    {
        DB::table('game_currency_exchange_rates')
            ->where('game_profile_key', self::PROFILE_KEY)
            ->where('revision', 1)
            ->delete();
    }
};
