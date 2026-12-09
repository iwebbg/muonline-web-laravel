<?php

namespace App\Game\Versions\Version97d99i;

use App\Game\GameAccountPasswordScheme;
use SensitiveParameter;

/**
 * Stores and checks MEMB_INFO.memb__pwd for the 97d+99i family in the configured password scheme.
 *
 * `plaintext` keeps the original DarksTeam column value. `bcrypt` stores a cost-10 bcrypt hash, as the Interweb
 * server's AuthServer expects; the hash is written with the `$2b$` prefix the server uses, which PHP's
 * `password_verify` accepts alongside `$2y$`.
 */
final readonly class AccountPasswordCodec97d99i
{
    private const int BCRYPT_COST = 10;

    /**
     * Returns the value to write into MEMB_INFO.memb__pwd for a new or changed password.
     */
    public function encode(#[SensitiveParameter] string $password): string
    {
        if ($this->scheme() !== GameAccountPasswordScheme::Bcrypt) {
            return $password;
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => self::BCRYPT_COST]);

        return '$2b$'.substr($hash, 4);
    }

    /**
     * Reports whether a typed password matches the stored column value; a plain value never opens a bcrypt account.
     */
    public function verify(
        #[SensitiveParameter] string $password,
        #[SensitiveParameter] string $storedValue,
    ): bool {
        if ($this->scheme() !== GameAccountPasswordScheme::Bcrypt) {
            return hash_equals($storedValue, $password);
        }

        if (! str_starts_with($storedValue, '$2')) {
            return false;
        }

        return password_verify($password, $storedValue);
    }

    /**
     * Resolves the configured scheme, treating anything unknown as plaintext's opposite: no match is made.
     */
    private function scheme(): ?GameAccountPasswordScheme
    {
        return GameAccountPasswordScheme::tryFrom((string) config('game.account_password_scheme'));
    }
}
