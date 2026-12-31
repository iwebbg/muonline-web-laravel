<?php

namespace App\Auth;

use App\Game\GameAccountPasswordScheme;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\Version1_0M\DarksTeamMd5PasswordCodec;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Carbon;
use SensitiveParameter;
use stdClass;

/**
 * Authenticates MuOnline accounts against the legacy MEMB_INFO table.
 */
final readonly class GameAccountUserProvider implements UserProvider
{
    /**
     * Creates the provider with Laravel's configured database manager.
     */
    public function __construct(
        private DatabaseManager $database,
        private GameVersionProfile $versionProfile,
        private DarksTeamMd5PasswordCodec $darksTeamMd5PasswordCodec,
    ) {}

    /**
     * Retrieves an account when Laravel restores an authenticated session.
     */
    public function retrieveById(mixed $identifier): ?Authenticatable
    {
        return $this->findByUsername((string) $identifier);
    }

    /**
     * Declines persistent-cookie authentication because MEMB_INFO has no token column.
     */
    public function retrieveByToken(mixed $identifier, #[SensitiveParameter] mixed $token): ?Authenticatable
    {
        return null;
    }

    /**
     * Ignores persistent-cookie token updates because remember-me login is disabled.
     */
    public function updateRememberToken(Authenticatable $user, #[SensitiveParameter] mixed $token): void {}

    /**
     * Retrieves the account candidate for one username and password attempt.
     *
     * @param  array<string, mixed>  $credentials
     */
    public function retrieveByCredentials(#[SensitiveParameter] array $credentials): ?Authenticatable
    {
        $username = $credentials['username'] ?? null;

        if (! is_string($username) || $username === '') {
            return null;
        }

        return $this->findByUsername($username);
    }

    /**
     * Validates the configured password scheme and account block state.
     *
     * @param  array<string, mixed>  $credentials
     */
    public function validateCredentials(Authenticatable $user, #[SensitiveParameter] array $credentials): bool
    {
        $password = $credentials['password'] ?? null;
        $passwordScheme = GameAccountPasswordScheme::configuredFor((string) config('game.profile.key'));

        if (! $user instanceof GameAccount || $user->blocked) {
            return false;
        }

        if (! is_string($password)) {
            return false;
        }

        return match ($passwordScheme) {
            GameAccountPasswordScheme::Plaintext => hash_equals($user->getAuthPassword(), $password),
            GameAccountPasswordScheme::Bcrypt => str_starts_with($user->getAuthPassword(), '$2') && password_verify($password, $user->getAuthPassword()),
            GameAccountPasswordScheme::DarksTeamMd5 => $this->validatesDarksTeamMd5($user, $password),
            default => false,
        };
    }

    /**
     * Performs no rehash because the game server owns this legacy password format.
     *
     * @param  array<string, mixed>  $credentials
     */
    public function rehashPasswordIfRequired(
        Authenticatable $user,
        #[SensitiveParameter] array $credentials,
        bool $force = false,
    ): void {}

    /**
     * Reads one minimal authentication record using a bound username condition.
     */
    private function findByUsername(string $username): ?GameAccount
    {
        $query = $this->database
            ->connection('game')
            ->table('MEMB_INFO')
            ->where('memb___id', $username)
            ->select([
                'memb_guid',
                'memb___id',
                'memb__pwd',
                'memb_name',
                'mail_addr',
                'bloc_code',
            ]);

        if ($this->versionProfile->capabilities()->characterVip) {
            $query->addSelect('IsVip');
        } else {
            // PostgreSQL folds an unquoted alias to lower case, which would leave the record without this property.
            $wrappedAlias = $query->getGrammar()->wrap('IsVip');
            $query->selectRaw('CAST(0 AS int) as '.$wrappedAlias);
        }

        if ($this->versionProfile->capabilities()->timedAccountBlocks) {
            $query->addSelect('bloc_expire');
        }

        $record = $query->first();

        if ($record === null) {
            return null;
        }

        return new GameAccount(
            guid: (int) $record->memb_guid,
            username: (string) $record->memb___id,
            displayName: (string) $record->memb_name,
            email: $record->mail_addr === null ? null : (string) $record->mail_addr,
            blocked: $this->isBlocked($record),
            vip: (int) $record->IsVip === 1,
            password: (string) $record->memb__pwd,
        );
    }

    /**
     * Reports whether the account is blocked now; a block with an end date, where the server has them, ends by itself.
     */
    private function isBlocked(stdClass $record): bool
    {
        if ((string) $record->bloc_code !== '1') {
            return false;
        }

        $blockedUntil = $record->bloc_expire ?? null;

        return $blockedUntil === null || Carbon::parse((string) $blockedUntil, 'UTC')->isFuture();
    }

    /**
     * Verifies one DarksTeam MD5 credential without a legacy SQL extended procedure.
     */
    private function validatesDarksTeamMd5(
        GameAccount $account,
        #[SensitiveParameter] string $password,
    ): bool {
        return $this->darksTeamMd5PasswordCodec->verify(
            $account->username,
            $password,
            $account->getAuthPassword(),
        );
    }
}
