<?php

namespace App\Game\Repositories;

use App\AccountRegistration\AccountRegistrationBlockReason;
use App\AccountRegistration\AccountRegistrationResult;
use App\AccountRegistration\Exceptions\AccountRegistrationRejected;
use App\AccountRegistration\PersonalCode;
use App\Game\Contracts\AccountRegistrationRepository;
use App\Game\Versions\Version97d99i\AccountPasswordCodec97d99i;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;
use RuntimeException;
use SensitiveParameter;

/**
 * Creates accounts in the Interweb Season 6 server's MEMB_INFO, whose passwords are bcrypt hashes.
 *
 * The game accepts an account only in its exact letter case, while the database forbids two that differ in case alone.
 */
final readonly class InterwebSeason6AccountRegistrationRepository implements AccountRegistrationRepository
{
    /**
     * Creates the repository with Laravel's configured connection manager.
     */
    public function __construct(
        private DatabaseManager $database,
        private AccountPasswordCodec97d99i $passwordCodec,
    ) {}

    /**
     * Atomically inserts MEMB_INFO, writing only the columns the website's database role may fill.
     *
     * @throws AccountRegistrationRejected When the name is taken or the personal code is missing or not accepted.
     * @throws RuntimeException When the database refuses the row for another reason.
     */
    public function register(
        string $username,
        #[SensitiveParameter] string $password,
        string $email,
        bool $requiresEmailVerification = true,
        #[SensitiveParameter] ?string $personalCode = null,
    ): AccountRegistrationResult {
        if (! PersonalCode::isAcceptable($personalCode, $password)) {
            throw new AccountRegistrationRejected(AccountRegistrationBlockReason::PersonalCodeInvalid);
        }

        $connection = $this->database->connection('game');

        try {
            return $connection->transaction(function () use (
                $connection,
                $username,
                $password,
                $email,
                $requiresEmailVerification,
                $personalCode,
            ): AccountRegistrationResult {
                $this->rejectExistingAccount($connection, $username);
                $storedPassword = $this->passwordCodec->encode($password);

                $accountGuid = $connection
                    ->table('MEMB_INFO')
                    ->insertGetId([
                        'memb___id' => $username,
                        'memb__pwd' => $storedPassword,
                        'memb_name' => $username,
                        'sno__numb' => $personalCode,
                        'mail_addr' => $email,
                        'bloc_code' => $requiresEmailVerification ? '1' : '0',
                        'ctl1_code' => '0',
                    ], 'memb_guid');

                return new AccountRegistrationResult(
                    accountGuid: (int) $accountGuid,
                    accountId: $username,
                    billingRecordCreated: false,
                    requiresEmailVerification: $requiresEmailVerification,
                );
            }, 3);
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                throw new AccountRegistrationRejected(
                    AccountRegistrationBlockReason::AccountAlreadyExists,
                    409,
                );
            }

            // The query exception and the driver's message can contain the personal code, so neither may reach a log.
            throw new RuntimeException(sprintf(
                'The game database refused the new account (SQLSTATE %s).',
                $exception->errorInfo[0] ?? 'unknown',
            ));
        }
    }

    /**
     * Rejects a username that is taken in any letter case before attempting the constrained insert.
     */
    private function rejectExistingAccount(
        Connection $connection,
        string $username,
    ): void {
        $accountExists = $connection
            ->table('MEMB_INFO')
            ->whereRaw('lower('.$connection->getQueryGrammar()->wrap('memb___id').') = ?', [strtolower($username)])
            ->exists();

        if ($accountExists) {
            throw new AccountRegistrationRejected(
                AccountRegistrationBlockReason::AccountAlreadyExists,
                409,
            );
        }
    }

    /**
     * Recognizes SQL Server, SQLite and PostgreSQL unique-key failures without parsing messages.
     */
    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        if (($exception->errorInfo[0] ?? null) === '23505') {
            return true;
        }

        $driverErrorCode = (int) ($exception->errorInfo[1] ?? 0);

        return in_array($driverErrorCode, [19, 2601, 2627], true);
    }
}
