<?php

namespace App\Installation;

use App\Installation\Contracts\ApplicationDatabaseInstaller;
use Illuminate\Database\DatabaseManager;
use InvalidArgumentException;
use PDO;

/**
 * Provisions the Laravel-owned PostgreSQL database and the one role that owns it.
 *
 * The role is neither superuser nor allowed to create roles or databases, and it owns only its own
 * database, so a leaked website password cannot reach the game database or other databases.
 */
final class PostgresApplicationDatabaseInstaller implements ApplicationDatabaseInstaller
{
    /**
     * Creates the installer with Laravel's configured database connection manager.
     */
    public function __construct(
        private readonly DatabaseManager $database,
    ) {}

    /**
     * Creates the restricted role and its own database idempotently, then proves the role can connect.
     */
    public function install(ApplicationDatabaseInstallation $installation): void
    {
        $databaseName = $this->quoteIdentifier($installation->databaseName);
        $roleName = $this->quoteIdentifier($installation->loginName);
        $connectionName = (string) config(
            'application_database.bootstrap.admin_connection',
            'application_admin_pgsql',
        );

        try {
            $pdo = $this->database->connection($connectionName)->getPdo();
            $password = $pdo->quote($installation->loginPassword);

            if ($this->scalar($pdo, 'SELECT 1 FROM pg_roles WHERE rolname = ?', [$installation->loginName]) === null) {
                $pdo->exec(
                    "CREATE ROLE {$roleName} LOGIN PASSWORD {$password} "
                    .'NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS',
                );
            }

            if ($this->scalar($pdo, 'SELECT 1 FROM pg_database WHERE datname = ?', [$installation->databaseName]) === null) {
                $pdo->exec("CREATE DATABASE {$databaseName} OWNER {$roleName}");
            }

            $pdo->exec("REVOKE ALL ON DATABASE {$databaseName} FROM PUBLIC");
        } finally {
            $this->database->purge($connectionName);
        }

        $this->verifyRuntimeConnection();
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
     * Confirms the restricted role can open the newly provisioned database.
     */
    private function verifyRuntimeConnection(): void
    {
        $connectionName = (string) config('database.default', 'pgsql');

        try {
            $this->database->connection($connectionName)->getPdo();
        } finally {
            $this->database->purge($connectionName);
        }
    }
}
