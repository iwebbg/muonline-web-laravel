<?php

declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';

/**
 * Forces one integration variable into every environment source Laravel reads.
 */
function forceInterwebIntegrationVariable(string $name, string $value): void
{
    if (! putenv($name.'='.$value)) {
        throw new RuntimeException(sprintf('Unable to set required integration environment variable [%s].', $name));
    }

    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

/*
 * The website runs as the two restricted roles created by the bootstrap commands. The bootstrap
 * administrator is intentionally absent here: only the seeding connection in the test base class
 * (INTEGRATION_PG_OWNER_*) can write test fixtures, and the application never sees it.
 */
$interwebIntegrationEnvironment = [
    'APP_CONFIG_CACHE' => sys_get_temp_dir().'/muonline-web-laravel-integration-interweb-'.getmypid().'-config.php',
    'APP_ENV' => 'testing',
    'APP_MAINTENANCE_DRIVER' => 'file',
    'APP_DB_BOOTSTRAP' => 'false',
    'APP_DB_ADMIN_USERNAME' => '',
    'APP_DB_ADMIN_PASSWORD' => '',
    'GAME_DB_ADMIN_USERNAME' => '',
    'GAME_DB_ADMIN_PASSWORD' => '',
    'BCRYPT_ROUNDS' => '4',
    'CACHE_STORE' => 'array',
    'DB_CONNECTION' => 'pgsql',
    'DB_URL' => '',
    'DB_HOST' => 'postgres-test',
    'DB_PORT' => '5432',
    'DB_DATABASE' => 'MuOnline_Web',
    'DB_USERNAME' => 'mu_web_app',
    'DB_SSLMODE' => 'disable',
    'GAME_DATA_SOURCE' => 'database',
    'GAME_DB_CONNECTION' => 'pgsql',
    'GAME_DB_HOST' => 'postgres-test',
    'GAME_DB_PORT' => '5432',
    'GAME_DB_MUONLINE' => 'MuOnline',
    'GAME_DB_RANKING' => 'MuOnline',
    'GAME_DB_BATTLE_CORE' => '',
    'GAME_DB_USERNAME' => 'mu_web_game',
    'GAME_DB_SSLMODE' => 'disable',
    'GAME_ACCOUNT_PASSWORD_SCHEME' => 'bcrypt',
    'GAME_SERVER_PROFILE' => 'interweb_97d99i',
    'GAME_WRITES_ENABLED' => 'false',
    'MAIL_MAILER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array',
];

foreach ($interwebIntegrationEnvironment as $name => $value) {
    forceInterwebIntegrationVariable($name, $value);
}

foreach (['DB_PASSWORD', 'GAME_DB_PASSWORD', 'INTEGRATION_PG_OWNER_PASSWORD'] as $requiredSecret) {
    if ((string) getenv($requiredSecret) === '') {
        throw new RuntimeException($requiredSecret.' must be provided by the integration compose file.');
    }
}
