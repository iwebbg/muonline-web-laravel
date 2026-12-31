<?php

namespace App\Game\Data;

/**
 * Carries one decoded account warehouse vault.
 */
final readonly class WarehouseVault
{
    /**
     * Creates one numbered vault with its occupied slots.
     *
     * @param  list<ItemSlot>  $items
     * @param  int|null  $slotCount  Cells of the vault; null means the usual 120.
     */
    public function __construct(
        public int $number,
        public bool $active,
        public array $items,
        public ?int $slotCount = null,
    ) {}

    /**
     * Serializes the vault for the interactive account panel.
     *
     * @return array{number: int, active: bool, items: list<array<string, bool|int|string>>, slotCount?: int}
     */
    public function toArray(): array
    {
        $vault = [
            'number' => $this->number,
            'active' => $this->active,
            'items' => array_map(
                static fn (ItemSlot $item): array => $item->toArray(),
                $this->items,
            ),
        ];

        if ($this->slotCount !== null) {
            $vault['slotCount'] = $this->slotCount;
        }

        return $vault;
    }
}
