<?php

namespace App\CreditEarning;

use App\Game\Contracts\ItemCatalog;
use App\Http\AccountPanelConfiguration;
use App\Models\CreditExchangeOffer;

/**
 * Presents exact exchange signatures with the same option labels as item tooltips.
 */
final readonly class CreditExchangeOfferPresenter
{
    /**
     * Creates the presenter with the shared bilingual item labels.
     */
    public function __construct(
        private AccountPanelConfiguration $accountPanelConfiguration,
        private ItemCatalog $itemCatalog,
    ) {}

    /**
     * Returns one offer ready for account and administrator views.
     *
     * @return array{title: string, options: list<string>, image: string|null}
     */
    public function present(CreditExchangeOffer $offer): array
    {
        $labels = $this->accountPanelConfiguration->itemOptionLabels();
        $definition = $this->itemCatalog->definitionFor($offer->item_group, $offer->item_index);
        $native = $definition?->nativeOptions;
        $excellentType = $definition?->excellentType ?? $offer->excellent_type;
        $prefix = $offer->excellent_mask > 0 && $offer->excellent_type !== 4
            ? $labels['excellentPrefix'].' '
            : '';
        $level = $offer->level > 0 ? ' +'.$offer->level : '';
        $options = [];

        if ($offer->has_skill) {
            $options[] = $labels['skill'];
        }

        if ($offer->has_luck) {
            $options[] = $offer->excellent_type === 1
                ? $labels['luckSoul']
                : $labels['luckCritical'];
        }

        if ($offer->option_level > 0) {
            $additionalOption = $native === null
                ? $this->legacyAdditionalOption(
                    $labels,
                    $definition?->optionType ?? $offer->option_type,
                    $excellentType,
                    $offer->option_level,
                )
                : str_replace('{value}', (string) ($offer->option_level * $native['additionalValue']), $native['additionalLabel'] ?? '');

            if ($additionalOption !== null) {
                $options[] = $additionalOption;
            }
        }

        $excellentLabels = match ($excellentType) {
            1 => $labels['excellent']['armor'],
            2 => $labels['excellent']['wizardry'],
            4 => $labels['excellent']['wing'],
            default => $labels['excellent']['weapon'],
        };

        if ($native === null) {
            foreach ($excellentLabels as $index => $excellentLabel) {
                if ($excellentLabel !== '' && ($offer->excellent_mask & (1 << $index)) !== 0) {
                    $options[] = $excellentLabel;
                }
            }
        } else {
            foreach ($native['excellent'] as $option) {
                if (($offer->excellent_mask & $option['bit']) !== 0) {
                    $options[] = $option['label'];
                }
            }
        }

        if ($offer->ancient_option > 0) {
            $options[] = $labels['ancientOption'].' +'.$offer->ancient_option;
        }

        return [
            'title' => $prefix.$offer->item_name_snapshot.$level,
            'options' => $options,
            'image' => $offer->item_image_snapshot,
        ];
    }

    /**
     * Formats the additional option of a legacy item exactly as the item tooltips do.
     *
     * Option type 1 is automatic HP recovery, 2 defense rate, 3 an item without the line and
     * 5 a percentage defense; type 0 adds defense to armor, wizardry damage to wizardry weapons
     * and damage to every other weapon.
     *
     * @param  array<string, mixed>  $labels
     */
    private function legacyAdditionalOption(array $labels, int $optionType, int $excellentType, int $optionLevel): ?string
    {
        return match (true) {
            $optionType === 1 => $labels['automaticHpRecovery'].' '.$optionLevel.'%',
            $optionType === 2 => $labels['additionalDefenseRate'].' +'.($optionLevel * 5),
            $optionType === 3 => null,
            $optionType === 5 => $labels['additionalDefense'].' +'.($optionLevel * 4).'%',
            $excellentType === 1 => $labels['additionalDefense'].' +'.($optionLevel * 4),
            $excellentType === 2 => $labels['additionalWizardryDamage'].' +'.($optionLevel * 4),
            default => $labels['additionalDamage'].' +'.($optionLevel * 4),
        };
    }
}
