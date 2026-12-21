<?php

namespace App\Referrals\Actions;

use App\Models\Administrator;
use App\Models\ReferralSetting;
use App\Models\ReferralSettingRevision;
use App\Referrals\ReferralSettings;
use Illuminate\Database\DatabaseManager;

/**
 * Persists the invite policy together with one immutable audit revision.
 */
final readonly class UpdateReferralSettings
{
    /**
     * Creates the action with the application database transaction boundary.
     */
    public function __construct(private DatabaseManager $database) {}

    /**
     * Saves the policy and its before/after snapshots atomically.
     */
    public function handle(ReferralSettings $settings, Administrator $administrator): ReferralSetting
    {
        return $this->database->transaction(function () use ($settings, $administrator): ReferralSetting {
            $model = ReferralSetting::query()->lockForUpdate()->first();
            $beforeSettings = $model instanceof ReferralSetting
                ? ReferralSettings::fromArray($model->settings)
                : ReferralSettings::defaults();
            $revision = ($model?->revision ?? 0) + 1;
            $attributes = [
                'settings' => $settings->toArray(),
                'revision' => $revision,
                'updated_by_administrator_id' => $administrator->getKey(),
            ];

            if ($model instanceof ReferralSetting) {
                $model->update($attributes);
            } else {
                $model = ReferralSetting::query()->create($attributes);
            }

            ReferralSettingRevision::query()->create([
                'referral_setting_id' => $model->getKey(),
                'revision' => $revision,
                'before_snapshot' => $beforeSettings->toArray(),
                'after_snapshot' => $settings->toArray(),
                'changed_by_administrator_id' => $administrator->getKey(),
            ]);

            return $model->refresh();
        });
    }
}
