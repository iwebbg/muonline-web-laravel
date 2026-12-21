<?php

namespace App\Referrals;

/**
 * Turns a visitor address into a keyed hash, so accounts can be compared without storing addresses.
 */
final class AddressFingerprint
{
    /**
     * Hashes an IPv4 address or the /64 network of an IPv6 address.
     *
     * One IPv6 household owns a whole /64 and changes the rest at will, so the full address proves nothing.
     */
    public static function for(?string $ipAddress): string
    {
        $address = $ipAddress ?? '';
        $packedAddress = $address === '' ? false : @inet_pton($address);

        if ($packedAddress !== false && strlen($packedAddress) === 16) {
            $address = bin2hex(substr($packedAddress, 0, 8)).'::/64';
        }

        return hash_hmac('sha256', $address, (string) config('app.key'));
    }

    /**
     * Reports whether an address can belong to a visitor on the public internet.
     */
    public static function isPublic(?string $ipAddress): bool
    {
        return filter_var(
            $ipAddress,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) !== false;
    }
}
