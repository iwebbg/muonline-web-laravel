<?php

namespace App\Game;

/**
 * Identifies password formats implemented by verified game-version adapters.
 */
enum GameAccountPasswordScheme: string
{
    case Plaintext = 'plaintext';
    case DarksTeamMd5 = 'darksteam_md5';
    case Bcrypt = 'bcrypt';

    /**
     * Resolves the configured scheme only when the active game profile can store and verify it.
     *
     * Bcrypt exists solely for the Interweb 97d+99i server; other adapters write their own legacy format.
     */
    public static function configuredFor(string $profileKey): ?self
    {
        $scheme = self::tryFrom((string) config('game.account_password_scheme'));

        if ($scheme === self::Bcrypt && $profileKey !== 'interweb_97d99i') {
            return null;
        }

        return $scheme;
    }
}
