<?php

namespace App\Http\Requests\Admin;

use App\Game\Versions\CharacterStatDefinition;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\GrandReset\GrandResetPointsMode;
use App\Models\Administrator;
use App\PkClear\PkClearPriceMode;
use App\Reset\InventoryPolicy;
use App\Reset\PointsMode;
use App\Reset\ResetLevelTier;
use App\Reset\ResetProfileReader;
use App\Reset\ResetProfileSettings;
use App\Reset\ResetRewardType;
use App\Shop\ShopOfferType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates only the character-rule section selected by the route.
 */
final class UpdateCharacterRuleProfileRequest extends FormRequest
{
    public const MAXIMUM_RESET_LEVEL_TIERS = 10;

    /**
     * Allows authenticated administrators through the request boundary.
     */
    public function authorize(): bool
    {
        return $this->user('admin') instanceof Administrator;
    }

    /**
     * Returns rules only for the focused character-rule form.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(ResetProfileReader $resetProfileReader, GameVersionProfile $versionProfile): array
    {
        $current = $resetProfileReader->current();
        $maximumStat = max(array_map(
            static fn (CharacterStatDefinition $stat): int => $stat->maximum,
            $versionProfile->stats(),
        ));
        $inventoryPolicies = $versionProfile->capabilities()->resetInventoryPolicies;
        $inventoryPolicyRule = $inventoryPolicies === null
            ? Rule::enum(InventoryPolicy::class)
            : Rule::in(array_map(static fn (InventoryPolicy $policy): string => $policy->value, $inventoryPolicies));

        return match ($this->profile()) {
            'reset' => [
                'enabled' => ['required', 'boolean'],
                'requiredLevel' => ['required', 'integer', 'min:1', 'max:400'],
                'vipRequiredLevel' => ['nullable', 'integer', 'min:1', 'max:400'],
                'resetLevelTiers' => ['sometimes', 'array', 'max:'.self::MAXIMUM_RESET_LEVEL_TIERS],
                'resetLevelTiers.*.fromResets' => ['required', 'integer', 'min:0', 'max:10000'],
                'resetLevelTiers.*.level' => ['required', 'integer', 'min:1', 'max:400'],
                'resetLevelTiers.*.vipLevel' => ['nullable', 'integer', 'min:1', 'max:400'],
                'maximumResets' => ['required', 'integer', 'min:'.max(1, $current->statResetRequiredResets), 'max:10000'],
                'maximumStat' => ['required', 'integer', 'min:1', 'max:'.$maximumStat],
                'baseZenCost' => ['required', 'integer', 'min:0', 'max:2000000000'],
                'vipBaseZenCost' => ['nullable', 'integer', 'min:0', 'max:2000000000'],
                'multiplyCostByReset' => ['required', 'boolean'],
                'clearStats' => ['required', 'boolean'],
                'pointsMode' => ['required', Rule::enum(PointsMode::class)],
                'pointsPerReset' => ['required', 'integer', 'min:0', 'max:'.$maximumStat],
                'resetPointsPerGrandReset' => ['sometimes', 'required', 'integer', 'min:0', 'max:1000000'],
                'inventoryPolicy' => ['required', $inventoryPolicyRule],
                'resetRewardType' => ['required', Rule::enum(ResetRewardType::class)],
                'resetRewardCredits' => ['exclude_unless:resetRewardType,credits', 'required_if:resetRewardType,credits', 'integer', 'min:1', 'max:9000000000000000'],
                'resetRewardShopOfferId' => [
                    'exclude_unless:resetRewardType,mystery_box',
                    'required_if:resetRewardType,mystery_box',
                    'integer',
                    Rule::exists('shop_offers', 'id')->where('type', ShopOfferType::MysteryBox->value),
                ],
            ],
            'grand-reset' => [
                'grandResetEnabled' => ['required', 'boolean'],
                'grandResetRequiredLevel' => ['required', 'integer', 'min:1', 'max:400'],
                'grandResetVipRequiredLevel' => ['nullable', 'integer', 'min:1', 'max:400'],
                'grandResetRequiredResets' => ['required', 'integer', 'min:1', 'max:10000'],
                'maximumGrandResets' => ['required', 'integer', 'min:1', 'max:10000'],
                'grandResetBaseZenCost' => ['required', 'integer', 'min:0', 'max:2000000000'],
                'grandResetVipBaseZenCost' => ['nullable', 'integer', 'min:0', 'max:2000000000'],
                'grandResetMultiplyCost' => ['required', 'boolean'],
                'grandResetClearStats' => ['required', 'boolean'],
                'grandResetPointsMode' => ['required', Rule::enum(GrandResetPointsMode::class)],
                'grandResetPoints' => ['required', 'integer', 'min:0', 'max:2000000000'],
                'grandResetInventoryPolicy' => ['required', $inventoryPolicyRule],
                'grandResetConsumeRequiredResets' => ['required', 'boolean'],
                'grandResetRewardType' => ['required', Rule::enum(ResetRewardType::class)],
                'grandResetRewardCredits' => ['exclude_unless:grandResetRewardType,credits', 'required_if:grandResetRewardType,credits', 'integer', 'min:1', 'max:9000000000000000'],
                'grandResetRewardShopOfferId' => [
                    'exclude_unless:grandResetRewardType,mystery_box',
                    'required_if:grandResetRewardType,mystery_box',
                    'integer',
                    Rule::exists('shop_offers', 'id')->where('type', ShopOfferType::MysteryBox->value),
                ],
            ],
            'stat-reset' => [
                'statResetEnabled' => ['required', 'boolean'],
                'statResetRequiredLevel' => ['required', 'integer', 'min:1', 'max:400'],
                'statResetRequiredResets' => ['required', 'integer', 'min:0', 'max:'.$current->maximumResets],
                'statResetZenCost' => ['required', 'integer', 'min:0', 'max:2000000000'],
                'statResetPointsFromResets' => ['required', 'boolean'],
                'levelUpPointsPerLevel' => ['required', 'integer', 'min:0', 'max:100'],
            ],
            'pk-clear' => [
                'pkClearEnabled' => ['required', 'boolean'],
                'pkClearRequiredLevel' => ['required', 'integer', 'min:1', 'max:400'],
                'pkClearBaseZenCost' => ['required', 'integer', 'min:0', 'max:2000000000'],
                'pkClearPriceMode' => ['required', Rule::enum(PkClearPriceMode::class)],
            ],
            'move-to-town' => [
                'moveToTownEnabled' => ['required', 'boolean'],
                'moveToTownMap' => ['required', 'integer', 'min:0', 'max:255'],
                'moveToTownX' => ['required', 'integer', 'min:0', 'max:255'],
                'moveToTownY' => ['required', 'integer', 'min:0', 'max:255'],
                'moveToTownZenCost' => ['required', 'integer', 'min:0', 'max:2000000000'],
            ],
            default => [],
        };
    }

    /**
     * Drops tier rows the administrator left completely empty.
     */
    protected function prepareForValidation(): void
    {
        if ($this->profile() !== 'reset' || ! is_array($this->input('resetLevelTiers'))) {
            return;
        }

        $filledRows = [];

        foreach ($this->input('resetLevelTiers') as $row) {
            if (! is_array($row)) {
                continue;
            }

            $values = array_map(
                static fn (mixed $value): string => trim((string) $value),
                array_intersect_key($row, array_flip(['fromResets', 'level', 'vipLevel'])),
            );

            if (implode('', $values) !== '') {
                $filledRows[] = array_map(static fn (string $value): ?string => $value === '' ? null : $value, $values);
            }
        }

        $this->merge(['resetLevelTiers' => $filledRows]);
    }

    /**
     * Requires tiers that start at 0 resets and climb without overlapping.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->profile() !== 'reset' || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $rows = array_values((array) $this->input('resetLevelTiers', []));

                if ($rows === []) {
                    return;
                }

                if ((int) $rows[0]['fromResets'] !== 0) {
                    $validator->errors()->add('resetLevelTiers.0.fromResets', __('ui.admin.reset_level_tiers_first_row'));

                    return;
                }

                foreach ($rows as $index => $row) {
                    if ($index > 0 && (int) $row['fromResets'] <= (int) $rows[$index - 1]['fromResets']) {
                        $validator->errors()->add('resetLevelTiers.'.$index.'.fromResets', __('ui.admin.reset_level_tiers_ascending'));

                        return;
                    }
                }
            },
        ];
    }

    /**
     * Merges the validated section into the current typed active policy.
     */
    public function settings(ResetProfileSettings $current): ResetProfileSettings
    {
        $validated = $this->validated();
        $profile = $this->profile();

        return new ResetProfileSettings(
            enabled: $profile === 'reset' ? (bool) $validated['enabled'] : $current->enabled,
            requiredLevel: $profile === 'reset' ? (int) $validated['requiredLevel'] : $current->requiredLevel,
            maximumResets: $profile === 'reset' ? (int) $validated['maximumResets'] : $current->maximumResets,
            maximumStat: $profile === 'reset' ? (int) $validated['maximumStat'] : $current->maximumStat,
            grandResetRequiredResets: $profile === 'grand-reset' ? (int) $validated['grandResetRequiredResets'] : $current->grandResetRequiredResets,
            baseZenCost: $profile === 'reset' ? (int) $validated['baseZenCost'] : $current->baseZenCost,
            multiplyCostByReset: $profile === 'reset' ? (bool) $validated['multiplyCostByReset'] : $current->multiplyCostByReset,
            clearStats: $profile === 'reset' ? (bool) $validated['clearStats'] : $current->clearStats,
            pointsMode: $profile === 'reset' ? PointsMode::from((string) $validated['pointsMode']) : $current->pointsMode,
            pointsPerReset: $profile === 'reset' ? (int) $validated['pointsPerReset'] : $current->pointsPerReset,
            inventoryPolicy: $profile === 'reset' ? InventoryPolicy::from((string) $validated['inventoryPolicy']) : $current->inventoryPolicy,
            resetRewardType: $profile === 'reset' ? ResetRewardType::from((string) $validated['resetRewardType']) : $current->resetRewardType,
            resetRewardCredits: $profile === 'reset' ? (int) ($validated['resetRewardCredits'] ?? 0) : $current->resetRewardCredits,
            resetRewardShopOfferId: $profile === 'reset' ? $this->optionalInteger($validated, 'resetRewardShopOfferId') : $current->resetRewardShopOfferId,
            grandResetEnabled: $profile === 'grand-reset' ? (bool) $validated['grandResetEnabled'] : $current->grandResetEnabled,
            grandResetRequiredLevel: $profile === 'grand-reset' ? (int) $validated['grandResetRequiredLevel'] : $current->grandResetRequiredLevel,
            maximumGrandResets: $profile === 'grand-reset' ? (int) $validated['maximumGrandResets'] : $current->maximumGrandResets,
            grandResetBaseZenCost: $profile === 'grand-reset' ? (int) $validated['grandResetBaseZenCost'] : $current->grandResetBaseZenCost,
            grandResetMultiplyCost: $profile === 'grand-reset' ? (bool) $validated['grandResetMultiplyCost'] : $current->grandResetMultiplyCost,
            grandResetClearStats: $profile === 'grand-reset' ? (bool) $validated['grandResetClearStats'] : $current->grandResetClearStats,
            grandResetPointsMode: $profile === 'grand-reset' ? GrandResetPointsMode::from((string) $validated['grandResetPointsMode']) : $current->grandResetPointsMode,
            grandResetPoints: $profile === 'grand-reset' ? (int) $validated['grandResetPoints'] : $current->grandResetPoints,
            grandResetInventoryPolicy: $profile === 'grand-reset' ? InventoryPolicy::from((string) $validated['grandResetInventoryPolicy']) : $current->grandResetInventoryPolicy,
            grandResetConsumeRequiredResets: $profile === 'grand-reset' ? (bool) $validated['grandResetConsumeRequiredResets'] : $current->grandResetConsumeRequiredResets,
            grandResetRewardType: $profile === 'grand-reset' ? ResetRewardType::from((string) $validated['grandResetRewardType']) : $current->grandResetRewardType,
            grandResetRewardCredits: $profile === 'grand-reset' ? (int) ($validated['grandResetRewardCredits'] ?? 0) : $current->grandResetRewardCredits,
            grandResetRewardShopOfferId: $profile === 'grand-reset' ? $this->optionalInteger($validated, 'grandResetRewardShopOfferId') : $current->grandResetRewardShopOfferId,
            statResetEnabled: $profile === 'stat-reset' ? (bool) $validated['statResetEnabled'] : $current->statResetEnabled,
            statResetRequiredLevel: $profile === 'stat-reset' ? (int) $validated['statResetRequiredLevel'] : $current->statResetRequiredLevel,
            statResetRequiredResets: $profile === 'stat-reset' ? (int) $validated['statResetRequiredResets'] : $current->statResetRequiredResets,
            statResetZenCost: $profile === 'stat-reset' ? (int) $validated['statResetZenCost'] : $current->statResetZenCost,
            pkClearEnabled: $profile === 'pk-clear' ? (bool) $validated['pkClearEnabled'] : $current->pkClearEnabled,
            pkClearRequiredLevel: $profile === 'pk-clear' ? (int) $validated['pkClearRequiredLevel'] : $current->pkClearRequiredLevel,
            pkClearBaseZenCost: $profile === 'pk-clear' ? (int) $validated['pkClearBaseZenCost'] : $current->pkClearBaseZenCost,
            pkClearPriceMode: $profile === 'pk-clear' ? PkClearPriceMode::from((string) $validated['pkClearPriceMode']) : $current->pkClearPriceMode,
            moveToTownEnabled: $profile === 'move-to-town' ? (bool) $validated['moveToTownEnabled'] : $current->moveToTownEnabled,
            moveToTownMap: $profile === 'move-to-town' ? (int) $validated['moveToTownMap'] : $current->moveToTownMap,
            moveToTownX: $profile === 'move-to-town' ? (int) $validated['moveToTownX'] : $current->moveToTownX,
            moveToTownY: $profile === 'move-to-town' ? (int) $validated['moveToTownY'] : $current->moveToTownY,
            moveToTownZenCost: $profile === 'move-to-town' ? (int) $validated['moveToTownZenCost'] : $current->moveToTownZenCost,
            resetPointsPerGrandReset: (int) ($validated['resetPointsPerGrandReset'] ?? $current->resetPointsPerGrandReset),
            vipRequiredLevel: $this->submittedOptionalInteger($validated, 'vipRequiredLevel', $current->vipRequiredLevel),
            vipBaseZenCost: $this->submittedOptionalInteger($validated, 'vipBaseZenCost', $current->vipBaseZenCost),
            grandResetVipRequiredLevel: $this->submittedOptionalInteger($validated, 'grandResetVipRequiredLevel', $current->grandResetVipRequiredLevel),
            grandResetVipBaseZenCost: $this->submittedOptionalInteger($validated, 'grandResetVipBaseZenCost', $current->grandResetVipBaseZenCost),
            statResetPointsFromResets: $profile === 'stat-reset' ? (bool) $validated['statResetPointsFromResets'] : $current->statResetPointsFromResets,
            levelUpPointsPerLevel: $profile === 'stat-reset' ? (int) $validated['levelUpPointsPerLevel'] : $current->levelUpPointsPerLevel,
            resetLevelTiers: $profile === 'reset' && array_key_exists('resetLevelTiers', $validated)
                ? ResetLevelTier::listFrom($validated['resetLevelTiers'])
                : $current->resetLevelTiers,
        );
    }

    /**
     * Returns the route-selected profile slug used by validation and merging.
     */
    private function profile(): string
    {
        return (string) $this->route('profile');
    }

    /**
     * Returns one optional validated integer without converting absence to zero.
     *
     * @param  array<string, mixed>  $validated
     */
    private function optionalInteger(array $validated, string $key): ?int
    {
        return isset($validated[$key]) ? (int) $validated[$key] : null;
    }

    /**
     * Reads one blankable field, keeping the saved value when the form did not contain it.
     *
     * A blank VIP field clears the VIP value. A missing one belongs to another section or to a
     * game version without VIP, so it must not change the policy.
     *
     * @param  array<string, mixed>  $validated
     */
    private function submittedOptionalInteger(array $validated, string $key, ?int $currentValue): ?int
    {
        if (! array_key_exists($key, $validated)) {
            return $currentValue;
        }

        return $this->optionalInteger($validated, $key);
    }
}
