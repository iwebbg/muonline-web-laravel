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

    /** Profiles whose own server stores a bcrypt hash in MEMB_INFO.memb__pwd. */
    private const array BCRYPT_PROFILES = ['interweb_97d99i', 'interweb_season_6'];

    /**
     * Resolves the configured scheme only when the active game profile can store and verify it.
     *
     * Bcrypt exists solely for the Interweb servers; other adapters write their own legacy format.
     */
    public static function configuredFor(string $profileKey): ?self
    {
        $scheme = self::tryFrom((string) config('game.account_password_scheme'));

        if ($scheme === self::Bcrypt && ! in_array($profileKey, self::BCRYPT_PROFILES, true)) {
            return null;
        }

        return $scheme;
    }
}
