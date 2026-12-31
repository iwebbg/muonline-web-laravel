<?php

namespace App\Game\Versions\InterwebSeason6;

use App\Game\Versions\MuEmuSeason6\ItemGeneratorCatalogMuEmuSeason6;

/**
 * Sells MuEMU's priced items, limited to the items and options of the Interweb Season 6 server.
 */
final class ItemGeneratorCatalogInterwebSeason6 extends ItemGeneratorCatalogMuEmuSeason6
{
    /**
     * Creates the generator with the server's item list and advanced options.
     */
    public function __construct(
        ItemCatalogInterwebSeason6 $itemCatalog,
        ItemGeneratorOptionsInterwebSeason6 $generatorOptions,
    ) {
        parent::__construct($itemCatalog, generatorOptions: $generatorOptions);
    }
}
