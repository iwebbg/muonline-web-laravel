<?php

namespace App\Game\Repositories;

use App\Database\GameTextQuery;
use App\Game\Contracts\ItemStorageRepository;
use App\Game\Data\AccountItemStorage;
use App\Game\Data\CharacterItemStorage;
use App\Game\Data\ItemSlot;
use App\Game\Data\WarehouseVault;
use App\Game\Versions\InterwebSeason6\ItemBoxInterwebSeason6;
use App\Game\Versions\InterwebSeason6\ItemCatalogInterwebSeason6;
use App\Game\Versions\InterwebSeason6\ItemCodecInterwebSeason6;
use App\Game\Versions\InterwebSeason6\ItemGridInterwebSeason6;
use Illuminate\Database\DatabaseManager;
use stdClass;

/**
 * Reads bags and vaults of the Interweb Season 6 server.
 *
 * Vault 0 is the open one, the row in "Warehouse". The closed vaults of "ExtWarehouse" are shown under their own
 * numbers with items marked as not movable, because only the server may write them.
 */
final readonly class InterwebSeason6ItemStorageRepository implements ItemStorageRepository
{
    private const int OPEN_VAULT = 0;

    /**
     * Creates the repository with the game database and the server's item rules.
     */
    public function __construct(
        private DatabaseManager $database,
        private ItemCodecInterwebSeason6 $codec,
        private ItemCatalogInterwebSeason6 $catalog,
        private ItemGridInterwebSeason6 $grid,
    ) {}

    /**
     * Returns the vaults of an account without choosing a character.
     */
    public function forAccount(string $accountId): AccountItemStorage
    {
        return $this->withWarehouse($accountId, new CharacterItemStorage(
            characterName: '',
            equipment: [],
            inventory: [],
        ));
    }

    /**
     * Returns the bag of an owned character with the vaults of its account.
     */
    public function forAccountAndCharacter(string $accountId, string $characterName): ?AccountItemStorage
    {
        $character = $this->database
            ->connection('game')
            ->table('Character')
            ->where('AccountID', $accountId)
            ->where('Name', $characterName)
            ->first(['Name', 'Inventory', 'ExtInventory']);

        if (! $character instanceof stdClass) {
            return null;
        }

        $bagSlotCount = $this->slotCount($this->grid->inventoryBoxes((int) $character->ExtInventory));
        $slots = $this->decodedSlots(
            $character->Inventory,
            ItemGridInterwebSeason6::EQUIPMENT_SLOTS + $bagSlotCount,
        );
        $equipment = array_slice($slots, 0, ItemGridInterwebSeason6::EQUIPMENT_SLOTS);
        $bag = array_map(
            static fn (ItemSlot $item): ItemSlot => $item->withSlot(
                $item->slot - ItemGridInterwebSeason6::EQUIPMENT_SLOTS,
            ),
            array_slice($slots, ItemGridInterwebSeason6::EQUIPMENT_SLOTS),
        );

        return $this->withWarehouse($accountId, new CharacterItemStorage(
            characterName: (string) $character->Name,
            equipment: $this->occupiedSlots($equipment),
            inventory: $this->occupiedSlots($bag),
            inventorySlotCount: $bagSlotCount,
        ));
    }

    /**
     * Adds the open vault and the closed ones to the character's storage.
     */
    private function withWarehouse(string $accountId, CharacterItemStorage $characterStorage): AccountItemStorage
    {
        $connection = $this->database->connection('game');
        $extension = $connection
            ->table('AccountCharacter')
            ->where('Id', $accountId)
            ->value('ExtWarehouse');
        $slotCount = $this->slotCount($this->grid->warehouseBoxes((int) $extension > 0));
        $openVault = $connection
            ->table('Warehouse')
            ->where('AccountID', $accountId)
            ->first(['Items', 'Money']);
        $closedVaults = $connection
            ->table('ExtWarehouse')
            ->where('AccountID', $accountId)
            ->where('Number', '>', self::OPEN_VAULT)
            ->orderBy('Number')
            ->get(['Number', 'Items']);
        $vaults = [];

        if ($openVault instanceof stdClass) {
            $vaults[] = new WarehouseVault(
                number: self::OPEN_VAULT,
                active: true,
                items: $this->occupiedSlots($this->decodedSlots($openVault->Items, $slotCount)),
                slotCount: $slotCount,
            );
        }

        foreach ($closedVaults as $closedVault) {
            $items = $this->occupiedSlots($this->decodedSlots($closedVault->Items, $slotCount));
            $vaults[] = new WarehouseVault(
                number: (int) $closedVault->Number,
                active: false,
                items: array_map(
                    static fn (ItemSlot $item): ItemSlot => $item->withTransferRefused(),
                    $items,
                ),
                slotCount: $slotCount,
            );
        }

        return new AccountItemStorage(
            character: $characterStorage,
            warehouseZen: (int) ($openVault->Money ?? 0),
            vaults: $vaults,
        );
    }

    /**
     * Decodes the first slots of a stored blob; missing bytes are empty slots.
     *
     * @return list<ItemSlot>
     */
    private function decodedSlots(mixed $storedBytes, int $slotCount): array
    {
        $expectedBytes = $slotCount * ItemCodecInterwebSeason6::SLOT_BYTES;
        $storage = str_pad(GameTextQuery::bytes($storedBytes) ?? '', $expectedBytes, "\xFF");

        return $this->codec->decode(substr($storage, 0, $expectedBytes), $slotCount);
    }

    /**
     * Returns the items with their names, sizes and pictures.
     *
     * @param  list<ItemSlot>  $slots
     * @return list<ItemSlot>
     */
    private function occupiedSlots(array $slots): array
    {
        $occupiedSlots = [];

        foreach ($slots as $slot) {
            if ($slot->isEmpty()) {
                continue;
            }

            $definition = $this->catalog->definitionFor((int) $slot->group, (int) $slot->index);
            $occupiedSlots[] = $definition === null ? $slot : $slot->withDefinition($definition);
        }

        return $occupiedSlots;
    }

    /**
     * Returns how many slots the boxes have together.
     *
     * @param  list<ItemBoxInterwebSeason6>  $boxes
     */
    private function slotCount(array $boxes): int
    {
        return array_sum(array_map(
            static fn (ItemBoxInterwebSeason6 $box): int => $box->slotCount(),
            $boxes,
        ));
    }
}
