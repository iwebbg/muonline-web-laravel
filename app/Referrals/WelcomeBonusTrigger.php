<?php

namespace App\Referrals;

/**
 * Selects the moment in which a new account earns its welcome bonus.
 */
enum WelcomeBonusTrigger: string
{
    case EmailVerified = 'email_verified';
    case HeroLevel = 'hero_level';
}
