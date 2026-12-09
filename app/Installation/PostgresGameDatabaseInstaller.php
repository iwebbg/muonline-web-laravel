<?php

namespace App\Installation;

use App\Game\Versions\Contracts\GameDatabaseProfile;
use App\Installation\Contracts\GameDatabaseInstaller;
use Illuminate\Database\DatabaseManager;
use InvalidArgumentException;
use PDO;

/**
 * Provisions the least-privilege PostgreSQL role the website uses against the game database.
 *
 * Grants are derived from the active profile's object list. Nothing is granted on the server's
 * private mu_runtime schema: if a write needs it, the failure must be reported, not papered over.
 */
final class PostgresGameDatabaseInstaller implements GameDatabaseInstaller
{
    /**
     * Creates the installer with Laravel's connection manager and the active game profile.
     */
    public function __construct(
        private readonly DatabaseManager $database,
        private readonly GameDatabaseProfile $profile,
    ) {}

    /**
     * Creates the role if missing and grants connect, read-all and the profile's exact write rights.
     */
    public function install(GameDatabaseInstallation $installation): void
    {
        $databaseName = $this->quoteIdentifier($installation->databaseName);
        $roleName = $this->quoteIdentifier($installation->loginName);
        $connectionName = (string) config('game.database_bootstrap.admin_connection', 'game_admin_pgsql');

        try {
            $pdo = $this->database->connection($connectionName)->getPdo();
            $password = $pdo->quote($installation->loginPassword);

            if ($this->scalar($pdo, 'SELECT 1 FROM pg_database WHERE datname = ?', [$installation->databaseName]) === null) {
                throw new InvalidArgumentException('The configured game database does not exist.');
            }

            if ($this->scalar($pdo, 'SELECT 1 FROM pg_roles WHERE rolname = ?', [$installation->loginName]) === null) {
                $pdo->exec(
                    "CREATE ROLE {$roleName} LOGIN PASSWORD {$password} "
                    .'NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS',
                );
            }

            $pdo->exec("GRANT CONNECT ON DATABASE {$databaseName} TO {$roleName}");
        } finally {
            $this->database->purge($connectionName);
        }

        $this->grantInsideGameDatabase($installation, $roleName);
        $this->verifyRuntimeConnection();
    }

    /**
     * Grants schema usage, read access everywhere and the exact write rights inside the game database.
     */
    private function grantInsideGameDatabase(GameDatabaseInstallation $installation, string $roleName): void
    {
        $connectionName = 'game_admin_pgsql_database';
        config(['database.connections.'.$connectionName => array_merge(
            (array) config('database.connections.'.config('game.database_bootstrap.admin_connection', 'game_admin_pgsql')),
            ['database' => $installation->databaseName],
        )]);

        try {
            $pdo = $this->database->connection($connectionName)->getPdo();
            $pdo->exec("GRANT USAGE ON SCHEMA public TO {$roleName}");
            $pdo->exec("GRANT SELECT ON ALL TABLES IN SCHEMA public TO {$roleName}");

            foreach ($this->profile->databaseObjectPermissions() as $object => $permissions) {
                $this->grantObject($pdo, $roleName, $object, $permissions);
            }
        } finally {
            $this->database->purge($connectionName);
        }
    }

    /**
     * Grants the write rights of one schema-qualified table or function.
     *
     * A right written as UPDATE(Column) or INSERT(Column) is granted on that column only.
     *
     * @param  list<string>  $permissions
     */
    private function grantObject(PDO $pdo, string $roleName, string $object, array $permissions): void
    {
        $parts = explode('.', $object);

        if (count($parts) !== 2) {
            throw new InvalidArgumentException('Unsafe PostgreSQL object identifier.');
        }

        [$schema, $name] = array_map($this->quoteIdentifier(...), $parts);

        if (in_array('EXECUTE', $permissions, true)) {
            $pdo->exec("GRANT EXECUTE ON FUNCTION {$schema}.{$name}() TO {$roleName}");

            return;
        }

        $tableRights = [];

        foreach ($permissions as $permission) {
            if (in_array($permission, ['INSERT', 'UPDATE', 'DELETE'], true)) {
                $tableRights[] = $permission;
            } elseif (preg_match('/\A(INSERT|UPDATE)\(([A-Za-z][A-Za-z0-9_]*)\)\z/', $permission, $columnRight) === 1) {
                $tableRights[] = $columnRight[1].' ('.$this->quoteIdentifier($columnRight[2]).')';
            }
        }

        if ($tableRights === []) {
            return;
        }

        $pdo->exec('GRANT '.implode(', ', $tableRights)." ON {$schema}.{$name} TO {$roleName}");
        $this->grantIdentitySequences($pdo, $roleName, $parts[0], $parts[1]);
    }

    /**
     * Lets the role advance identity columns of a table it may insert into.
     */
    private function grantIdentitySequences(PDO $pdo, string $roleName, string $schema, string $table): void
    {
        $statement = $pdo->prepare(
            'SELECT pg_get_serial_sequence(quote_ident(?) || \'.\' || quote_ident(?), a.attname) '
            .'FROM pg_attribute a WHERE a.attrelid = (quote_ident(?) || \'.\' || quote_ident(?))::regclass '
            .'AND a.attnum > 0 AND NOT a.attisdropped',
        );
        $statement->execute([$schema, $table, $schema, $table]);

        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $sequence) {
            if (is_string($sequence) && $sequence !== '') {
                $pdo->exec("GRANT USAGE ON SEQUENCE {$sequence} TO {$roleName}");
            }
        }
    }

    /**
     * Reads one scalar value with bound parameters.
     *
     * @param  list<string>  $bindings
     */
    private function scalar(PDO $pdo, string $query, array $bindings): mixed
    {
        $statement = $pdo->prepare($query);
        $statement->execute($bindings);
        $value = $statement->fetchColumn();

        return $value === false ? null : $value;
    }

    /**
     * Accepts only predictable identifiers before double-quoting them.
     */
    private function quoteIdentifier(string $identifier): string
    {
        if (preg_match('/\A[A-Za-z][A-Za-z0-9_]{0,62}\z/', $identifier) !== 1) {
            throw new InvalidArgumentException('Unsafe PostgreSQL identifier.');
        }

        return '"'.$identifier.'"';
    }

    /**
     * Confirms the restricted role can open the configured game database.
     */
    private function verifyRuntimeConnection(): void
    {
        try {
            $this->database->connection('game')->getPdo();
        } finally {
            $this->database->purge('game');
        }
    }
}
