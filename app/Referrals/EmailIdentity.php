<?php

namespace App\Referrals;

/**
 * Recognizes one mailbox behind its usual spelling variants without storing the address.
 */
final class EmailIdentity
{
    /** @var list<string> */
    private const DOT_INSENSITIVE_DOMAINS = ['gmail.com', 'googlemail.com'];

    /**
     * Returns the lowercase domain of an email address.
     */
    public static function domain(string $email): string
    {
        $separatorPosition = strrpos($email, '@');

        if ($separatorPosition === false) {
            return '';
        }

        return strtolower(trim(substr($email, $separatorPosition + 1)));
    }

    /**
     * Returns a keyed hash that is equal for player+one@gmail.com and pla.yer@gmail.com.
     */
    public static function fingerprint(string $email): string
    {
        $domain = self::domain($email);
        $mailbox = strtolower(trim(explode('@', $email)[0]));
        $mailbox = explode('+', $mailbox)[0];

        if (in_array($domain, self::DOT_INSENSITIVE_DOMAINS, true)) {
            $mailbox = str_replace('.', '', $mailbox);
            $domain = 'gmail.com';
        }

        return hash_hmac('sha256', $mailbox.'@'.$domain, (string) config('app.key'));
    }
}
