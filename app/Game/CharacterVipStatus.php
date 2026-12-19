<?php

namespace App\Game;

/**
 * Interprets the character-level VIP columns of the 97d+99i schema the way the game server does.
 */
final class CharacterVipStatus
{
    /**
     * Reports whether the flag is set and the paid time has not run out yet.
     *
     * The server leaves IsVip at 1 after the time runs out, so the flag alone proves nothing.
     *
     * @param  mixed  $isVip  Raw Character.IsVip value.
     * @param  mixed  $expiresAt  Raw Character.VipExpirationTime value in Unix seconds.
     */
    public static function isActive(mixed $isVip, mixed $expiresAt): bool
    {
        return (int) $isVip === 1 && (int) $expiresAt > now()->getTimestamp();
    }
}
