<?php

namespace App\Referrals;

/**
 * Carries the complete administrator policy for the welcome bonus, friend invites and invite contest.
 */
final readonly class ReferralSettings
{
    /** @var list<string> */
    private const DEFAULT_BLOCKED_EMAIL_DOMAINS = [
        '10minutemail.com',
        '20minutemail.com',
        'dispostable.com',
        'emailondeck.com',
        'fakeinbox.com',
        'getnada.com',
        'guerrillamail.com',
        'guerrillamail.net',
        'mail.tm',
        'maildrop.cc',
        'mailinator.com',
        'mailnesia.com',
        'minuteinbox.com',
        'mohmal.com',
        'sharklasers.com',
        'temp-mail.io',
        'temp-mail.org',
        'tempmail.com',
        'tempmail.dev',
        'tempmailo.com',
        'tempr.email',
        'throwawaymail.com',
        'trashmail.com',
        'yopmail.com',
    ];

    /**
     * Creates one immutable policy from validated administrator values.
     *
     * @param  list<string>  $blockedEmailDomains  Lowercase domains; their subdomains are blocked too.
     * @param  int  $requiredResets  Resets one hero must reach; zero ignores resets.
     * @param  int  $requiredLevel  Level that also satisfies the invite; zero ignores the level.
     * @param  string|null  $contestStartsOn  First contest day as Y-m-d in the server timezone.
     * @param  string|null  $contestEndsOn  Last contest day as Y-m-d in the server timezone.
     * @param  list<array{en: string, bg: string}>  $contestPrizes  Prizes ordered from first place down.
     */
    public function __construct(
        public bool $welcomeEnabled,
        public int $welcomeCredits,
        public WelcomeBonusTrigger $welcomeTrigger,
        public int $welcomeLevel,
        public int $welcomeMaximumPerAddress,
        public array $blockedEmailDomains,
        public bool $referralEnabled,
        public int $cookieDays,
        public int $requiredResets,
        public int $requiredLevel,
        public int $minimumAccountAgeDays,
        public int $referrerCredits,
        public int $invitedCredits,
        public bool $rejectSameAddress,
        public int $maximumPaidInvites,
        public int $dailyPaidInvites,
        public bool $contestEnabled,
        public ?string $contestStartsOn,
        public ?string $contestEndsOn,
        public array $contestPrizes,
    ) {}

    /**
     * Returns the safe starting policy: every amount is ready, but nothing is paid until it is switched on.
     */
    public static function defaults(): self
    {
        return new self(
            welcomeEnabled: false,
            welcomeCredits: 50,
            welcomeTrigger: WelcomeBonusTrigger::HeroLevel,
            welcomeLevel: 50,
            welcomeMaximumPerAddress: 2,
            blockedEmailDomains: self::DEFAULT_BLOCKED_EMAIL_DOMAINS,
            referralEnabled: false,
            cookieDays: 30,
            requiredResets: 5,
            requiredLevel: 0,
            minimumAccountAgeDays: 0,
            referrerCredits: 100,
            invitedCredits: 50,
            rejectSameAddress: true,
            maximumPaidInvites: 20,
            dailyPaidInvites: 5,
            contestEnabled: false,
            contestStartsOn: null,
            contestEndsOn: null,
            contestPrizes: [],
        );
    }

    /**
     * Restores a stored policy and fills values added after it was saved with their defaults.
     *
     * @param  array<string, mixed>  $values
     */
    public static function fromArray(array $values): self
    {
        $knownValues = array_intersect_key($values, self::defaults()->toArray());
        $completeValues = [...self::defaults()->toArray(), ...$knownValues];
        $completeValues['welcomeTrigger'] = WelcomeBonusTrigger::from((string) $completeValues['welcomeTrigger']);

        return new self(...$completeValues);
    }

    /**
     * Returns every value in the shape used for persistence, revisions and forms.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $values = get_object_vars($this);
        $values['welcomeTrigger'] = $this->welcomeTrigger->value;

        return $values;
    }

    /**
     * Returns the same policy without friend invites, for profiles that cannot offer them.
     */
    public function withoutReferrals(): self
    {
        return self::fromArray([
            ...$this->toArray(),
            'referralEnabled' => false,
            'contestEnabled' => false,
        ]);
    }

    /**
     * Reports whether an address belongs to a blocked temporary-mail domain or one of its subdomains.
     */
    public function blocksEmailDomain(string $emailDomain): bool
    {
        $normalizedDomain = strtolower($emailDomain);

        foreach ($this->blockedEmailDomains as $blockedDomain) {
            if ($normalizedDomain === $blockedDomain) {
                return true;
            }

            if (str_ends_with($normalizedDomain, '.'.$blockedDomain)) {
                return true;
            }
        }

        return false;
    }
}
