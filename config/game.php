<?php

use App\Game\Versions\Interweb97d99i\Interweb97d99iProfile;
use App\Game\Versions\InterwebSeason6\InterwebSeason6Profile;
use App\Game\Versions\MuDevsSeason21\MuDevsSeason21Profile;
use App\Game\Versions\MuEmuSeason6\MuEmuSeason6Profile;
use App\Game\Versions\Version1_0M\Version1_0MProfile;
use App\Game\Versions\Version97d99i\Version97d99iProfile;

$serverProfileKey = env('GAME_SERVER_PROFILE', 'darksteam_97d99i');
$serverProfileDefaults = match ($serverProfileKey) {
    'mudevs_season_21' => [
        'name' => 'MuOnline MUDevs Season 21',
        'version' => 'S21.1-2',
    ],
    'darksteam_1_0m' => [
        'name' => 'MuOnline DarksTeam 1.0M',
        'version' => '0.99.60/62T (1.0M)',
    ],
    'interweb_97d99i' => [
        'name' => 'MuOnline Interweb 97d+99i',
        'version' => '97d + 99i',
    ],
    'muemu_season_6' => [
        'name' => 'MuOnline MuEMU Season 6',
        'version' => 'Season 6 Episode 3 Update 32',
    ],
    'interweb_season_6' => [
        'name' => 'MuOnline Interweb Season 6',
        'version' => 'Season 6 Episode 3',
        'experience' => '500x',
    ],
    default => [
        'name' => 'MuOnline 97d+99i',
        'version' => '97d + 99i',
    ],
};

return [
    'data_source' => env('GAME_DATA_SOURCE', 'fixture'),

    's21_warehouse_preview_enabled' => filter_var(
        env('GAME_S21_WAREHOUSE_PREVIEW_ENABLED', false),
        FILTER_VALIDATE_BOOL,
    ),

    'database_bootstrap' => [
        'enabled' => env('APP_DB_BOOTSTRAP', false),
        'admin_connection' => env('GAME_DB_CONNECTION') === 'pgsql' ? 'game_admin_pgsql' : 'game_admin',
        'role' => 'muonline_web_application',
    ],

    'writes_enabled' => filter_var(
        env('GAME_WRITES_ENABLED', false),
        FILTER_VALIDATE_BOOL,
    ),

    'account_password_scheme' => env(
        'GAME_ACCOUNT_PASSWORD_SCHEME',
        in_array($serverProfileKey, ['interweb_97d99i', 'interweb_season_6'], true) ? 'bcrypt' : 'plaintext',
    ),

    'password_reset_ttl_minutes' => (int) env('GAME_PASSWORD_RESET_TTL_MINUTES', 60),

    'account_activation_ttl_minutes' => (int) env('GAME_ACCOUNT_ACTIVATION_TTL_MINUTES', 1_440),

    'ranking_limit' => (int) env('GAME_RANKING_LIMIT', 10),

    'database_connections' => [
        'primary' => 'game',
        'rankings' => env('GAME_RANKING_CONNECTION', 'game'),
        'battle_core' => 'battle_core',
    ],

    'battle_core' => [
        'reads_enabled' => filter_var(env('GAME_BATTLE_CORE_READS_ENABLED', false), FILTER_VALIDATE_BOOL),
        'server_codes' => array_values(array_unique(array_map(
            'intval',
            array_filter(
                explode(',', (string) env('GAME_BATTLE_CORE_SERVER_CODES', '19,20')),
                static fn (string $code): bool => ctype_digit(trim($code)),
            ),
        ))),
    ],

    'event_timezone' => env('GAME_EVENT_TIMEZONE', 'Europe/Sofia'),

    'content_timezone' => env(
        'GAME_CONTENT_TIMEZONE',
        env('GAME_EVENT_TIMEZONE', 'Europe/Sofia'),
    ),

    'event_profile' => env('GAME_EVENT_PROFILE', $serverProfileKey),

    'event_home_limit' => (int) env('GAME_EVENT_HOME_LIMIT', 3),

    'market_listing_duration_days' => max(
        1,
        (int) env('GAME_MARKET_LISTING_DURATION_DAYS', 30),
    ),

    'server_status' => [
        'host' => env('GAME_SERVER_STATUS_HOST', env('GAME_DB_HOST', '127.0.0.1')),
        'port' => (int) env('GAME_SERVER_STATUS_PORT', $serverProfileKey === 'interweb_season_6' ? 57900 : 55901),
        'timeout_seconds' => (float) env('GAME_SERVER_STATUS_TIMEOUT_SECONDS', 0.5),
        'cache_seconds' => (int) env('GAME_SERVER_STATUS_CACHE_SECONDS', 10),
    ],

    'server_directory' => [
        'status_cache_seconds' => 600,
        'status_connect_timeout_seconds' => 1.0,
        'status_timeout_seconds' => 2.0,
    ],

    'profile' => [
        'key' => $serverProfileKey,
        'name' => env('GAME_SERVER_NAME', $serverProfileDefaults['name']),
        'version' => env('GAME_SERVER_VERSION', $serverProfileDefaults['version']),
        'experience' => $serverProfileDefaults['experience'] ?? '9999x',
        'drop' => '60%',
        'capacity' => 500,
    ],

    'version_profiles' => [
        'mudevs_season_21' => MuDevsSeason21Profile::class,
        'darksteam_97d99i' => Version97d99iProfile::class,
        'darksteam_1_0m' => Version1_0MProfile::class,
        'muemu_season_6' => MuEmuSeason6Profile::class,
        'interweb_97d99i' => Interweb97d99iProfile::class,
        'interweb_season_6' => InterwebSeason6Profile::class,
    ],
];
