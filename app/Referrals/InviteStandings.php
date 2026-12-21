<?php

namespace App\Referrals;

use App\Auth\GameAccount;
use App\Auth\GameAccountUserProvider;
use App\Game\Contracts\AccountReadRepository;
use App\Models\Referral;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Ranks referrers by paid invites, for the contest period when one is running or for all time.
 */
final readonly class InviteStandings
{
    private const PUBLIC_CACHE_SECONDS = 300;

    /** Extra rows read so that blocked accounts can be left out of the public list. */
    private const PUBLIC_CANDIDATES = 30;

    /**
     * Creates the ranking with the read-only sources used for public hero names.
     */
    public function __construct(
        private GameAccountUserProvider $gameAccounts,
        private AccountReadRepository $accountCharacters,
        private ReferralSettingReader $settingReader,
    ) {}

    /**
     * Returns the leading referrers with their real account names, for administrators only.
     *
     * Equal results are ordered by who reached them first.
     *
     * @return list<array{rank: int, accountId: string, friends: int, credits: int}>
     */
    public function top(ReferralSettings $settings, int $limit): array
    {
        $rows = $this->paidInvites($settings)
            ->toBase()
            ->select('referrer_account_id')
            ->selectRaw('COUNT(*) as friends')
            ->selectRaw('SUM(referrer_credits) as credits')
            ->groupBy('referrer_account_id')
            ->orderByRaw('COUNT(*) DESC')
            ->orderByRaw('MAX(paid_at) ASC')
            ->orderBy('referrer_account_id')
            ->limit($limit)
            ->get();
        $standings = [];

        foreach ($rows as $row) {
            $standings[] = [
                'rank' => count($standings) + 1,
                'accountId' => (string) $row->referrer_account_id,
                'friends' => (int) $row->friends,
                'credits' => (int) $row->credits,
            ];
        }

        return $standings;
    }

    /**
     * Returns the cached public ranking, where players appear under their strongest hero's name.
     *
     * @return list<array{rank: int, name: string, friends: int}>
     */
    public function publicTop(ReferralSettings $settings, int $limit = 10): array
    {
        $cacheKey = 'invite-standings:'.$this->settingReader->revision().':'.$limit;

        return Cache::remember(
            $cacheKey,
            self::PUBLIC_CACHE_SECONDS,
            fn (): array => $this->buildPublicTop($settings, $limit),
        );
    }

    /**
     * Counts the paid invites of one account in the ranked period.
     */
    public function friendsFor(ReferralSettings $settings, string $accountId): int
    {
        return $this->paidInvites($settings)
            ->where('referrer_account_id', $accountId)
            ->count();
    }

    /**
     * Selects paid invites inside the contest period, or every paid invite without a contest.
     *
     * @return Builder<Referral>
     */
    private function paidInvites(ReferralSettings $settings): Builder
    {
        $timezone = (string) config('game.event_timezone');
        $query = Referral::query()->where('status', InviteRewardStatus::Paid);

        if (! $settings->contestEnabled) {
            return $query;
        }

        if ($settings->contestStartsOn !== null) {
            $startsAt = CarbonImmutable::parse($settings->contestStartsOn, $timezone)->startOfDay();
            $query->where('paid_at', '>=', $startsAt->utc());
        }

        if ($settings->contestEndsOn !== null) {
            $endsAt = CarbonImmutable::parse($settings->contestEndsOn, $timezone)->addDay()->startOfDay();
            $query->where('paid_at', '<', $endsAt->utc());
        }

        return $query;
    }

    /**
     * Replaces account names with hero names and leaves blocked accounts out.
     *
     * @return list<array{rank: int, name: string, friends: int}>
     */
    private function buildPublicTop(ReferralSettings $settings, int $limit): array
    {
        $publicStandings = [];

        foreach ($this->top($settings, self::PUBLIC_CANDIDATES) as $standing) {
            if (count($publicStandings) === $limit) {
                break;
            }

            if ($this->isBlocked($standing['accountId'])) {
                continue;
            }

            $publicStandings[] = [
                'rank' => count($publicStandings) + 1,
                'name' => $this->publicName($standing['accountId']),
                'friends' => $standing['friends'],
            ];
        }

        return $publicStandings;
    }

    /**
     * Reports a moderation block; an unreachable game database must not break the home page.
     */
    private function isBlocked(string $accountId): bool
    {
        $account = rescue(
            fn () => $this->gameAccounts->retrieveById($accountId),
            report: false,
        );

        return $account instanceof GameAccount && $account->blocked;
    }

    /**
     * Returns the strongest hero's name, or the masked account name when no hero can be read.
     */
    private function publicName(string $accountId): string
    {
        $characters = rescue(
            fn (): array => $this->accountCharacters->charactersFor($accountId),
            [],
            report: false,
        );
        $strongestCharacter = collect($characters)
            ->sortBy([
                ['grandResets', 'desc'],
                ['resets', 'desc'],
                ['level', 'desc'],
            ])
            ->first();

        return $strongestCharacter?->name ?? MaskedAccountName::mask($accountId);
    }
}
