<?php

namespace App\Referrals;

use App\Models\ReferralCode;
use Illuminate\Database\UniqueConstraintViolationException;
use RuntimeException;

/**
 * Issues one short random invite code per account and resolves codes back to accounts.
 */
final class InviteCodes
{
    public const COOKIE_NAME = 'invite_code';

    /** Letters and digits that cannot be confused when a code is typed by hand. */
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    private const LENGTH = 8;

    private const MAXIMUM_ATTEMPTS = 5;

    /**
     * Returns the permanent code of an account and creates it on first use.
     *
     * A unique violation means either a taken code or a parallel request for the same account, so the
     * account's code is read again before another one is drawn.
     */
    public function codeFor(string $accountId): string
    {
        for ($attempt = 1; $attempt <= self::MAXIMUM_ATTEMPTS; $attempt++) {
            $existingCode = ReferralCode::query()
                ->where('account_id', $accountId)
                ->value('code');

            if (is_string($existingCode)) {
                return $existingCode;
            }

            try {
                return ReferralCode::query()->create([
                    'account_id' => $accountId,
                    'code' => $this->randomCode(),
                ])->code;
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new RuntimeException('A unique invite code could not be created.');
    }

    /**
     * Returns the account behind a code or null for an unknown one.
     */
    public function accountFor(?string $code): ?string
    {
        if ($code === null || $code === '') {
            return null;
        }

        $accountId = ReferralCode::query()
            ->where('code', strtolower($code))
            ->value('account_id');

        return is_string($accountId) ? $accountId : null;
    }

    /**
     * Draws one code from a cryptographically secure source.
     */
    private function randomCode(): string
    {
        $code = '';
        $lastIndex = strlen(self::ALPHABET) - 1;

        for ($position = 0; $position < self::LENGTH; $position++) {
            $code .= self::ALPHABET[random_int(0, $lastIndex)];
        }

        return $code;
    }
}
