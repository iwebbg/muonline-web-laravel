<?php

namespace App\Game\Contracts;

use App\AccountRegistration\AccountRegistrationResult;
use App\AccountRegistration\Exceptions\AccountRegistrationRejected;
use SensitiveParameter;

/**
 * Defines the version adapter that creates one complete game account.
 */
interface AccountRegistrationRepository
{
    /**
     * Atomically inserts the records required by the active game profile.
     *
     * @param  string|null  $personalCode  Required by profiles with the personalCode capability; the others ignore it.
     *
     * @throws AccountRegistrationRejected When the name is taken or a required personal code is missing or not accepted.
     */
    public function register(
        string $username,
        #[SensitiveParameter] string $password,
        string $email,
        bool $requiresEmailVerification = true,
        #[SensitiveParameter] ?string $personalCode = null,
    ): AccountRegistrationResult;
}
