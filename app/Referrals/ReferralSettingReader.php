<?php

namespace App\Referrals;

use App\Game\Versions\Contracts\GameVersionProfile;
use App\Models\ReferralSetting;
use App\Models\ReferralSettingRevision;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the active invite policy with safe defaults before the first administrator save.
 */
final readonly class ReferralSettingReader
{
    /**
     * Creates the reader with the selected game adapter.
     */
    public function __construct(private GameVersionProfile $versionProfile) {}

    /**
     * Returns the saved policy, with invites switched off where the game adapter has no invite page.
     */
    public function current(): ReferralSettings
    {
        $storedSettings = ReferralSetting::query()->first();
        $settings = $storedSettings instanceof ReferralSetting
            ? ReferralSettings::fromArray($storedSettings->settings)
            : ReferralSettings::defaults();

        if (! $this->versionProfile->capabilities()->allowsRoute('account.invites.index')) {
            return $settings->withoutReferrals();
        }

        return $settings;
    }

    /**
     * Returns the active revision number or zero before the first save.
     */
    public function revision(): int
    {
        return (int) (ReferralSetting::query()->value('revision') ?? 0);
    }

    /**
     * Returns the newest immutable policy revisions.
     *
     * @return Collection<int, ReferralSettingRevision>
     */
    public function recentRevisions(int $limit = 9): Collection
    {
        return ReferralSettingRevision::query()
            ->latest('revision')
            ->limit(max(1, min($limit, 25)))
            ->get();
    }
}
