<?php

namespace App\Game\Versions\InterwebSeason6;

use App\Game\Versions\MuEmuSeason6\ItemGrantRulesMuEmuSeason6;

/**
 * Limits granted items to those the Interweb Season 6 server has, with the options it knows.
 */
final readonly class ItemGrantRulesInterwebSeason6 extends ItemGrantRulesMuEmuSeason6
{
    /**
     * Creates the rules with the server's item list and advanced options.
     */
    public function __construct(
        private ItemCatalogInterwebSeason6 $catalog,
        ItemGeneratorOptionsInterwebSeason6 $options,
    ) {
        parent::__construct($options);
    }

    /**
     * Rejects items the server does not have before a serial is reserved or Credits are charged.
     *
     * @param  array<string, int|bool|string|null>  $options
     */
    public function allowsConstruction(array $options): bool
    {
        $identity = explode(':', (string) ($options['item_code'] ?? ''), 2);
        $group = (int) ($options['group'] ?? $identity[0] ?? -1);
        $index = (int) ($options['index'] ?? $identity[1] ?? -1);

        return $this->catalog->definitionFor($group, $index) !== null
            && parent::allowsConstruction($options);
    }
}
