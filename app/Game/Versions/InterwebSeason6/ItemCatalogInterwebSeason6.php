<?php

namespace App\Game\Versions\InterwebSeason6;

use App\Game\Versions\MuEmuSeason6\ItemCatalogMuEmuSeason6;

/**
 * Reads the 910 items of the Interweb Season 6 server.
 *
 * Generated from the server's config/items/items.json, with the pictures of the MuEMU catalog. MuEMU's own custom
 * items are left out, because the server and its client do not have them.
 */
final class ItemCatalogInterwebSeason6 extends ItemCatalogMuEmuSeason6
{
    /**
     * Creates the catalog with the server's own item list.
     */
    public function __construct()
    {
        parent::__construct(resource_path('game/interweb_season_6/items.json'));
    }
}
