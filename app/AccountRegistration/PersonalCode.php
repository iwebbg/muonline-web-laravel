<?php

namespace App\AccountRegistration;

use SensitiveParameter;

/**
 * Holds the rules of the personal code that a player chooses for the game.
 *
 * The game asks for it to delete a character, to leave or disband a guild, and to set or remove the vault code. It
 * compares the code exactly, in its letter case. The rule is the one of the server's own admin panel.
 */
final class PersonalCode
{
    public const int MAXIMUM_LENGTH = 7;

    public const string PATTERN = '/\A[A-Za-z0-9]{1,7}\z/';

    /**
     * Reports whether a code may be stored for an account with the given password.
     */
    public static function isAcceptable(
        #[SensitiveParameter] ?string $personalCode,
        #[SensitiveParameter] string $password,
    ): bool {
        if ($personalCode === null || $personalCode === $password) {
            return false;
        }

        return preg_match(self::PATTERN, $personalCode) === 1;
    }
}
