<?php

namespace App\Reset;

/**
 * Carries the complete calculated outcome of a reset without mutating game data.
 */
final readonly class ResetPreview
{
    /**
     * Creates an immutable preview with eligibility and before/after values.
     *
     * @param  list<ResetBlockReason>  $blockReasons
     * @param  int  $requiredLevel  Level that applies to this character now.
     * @param  int  $normalRequiredLevel  Level without active VIP.
     * @param  int|null  $vipRequiredLevel  Level with active VIP, or null when both are equal.
     * @param  int  $grandResetBonusPoints  Part of the resulting points that comes from grand resets.
     */
    public function __construct(
        public string $characterName,
        public bool $eligible,
        public array $blockReasons,
        public int $requiredLevel,
        public int $normalRequiredLevel,
        public ?int $vipRequiredLevel,
        public bool $vipActive,
        public int $maximumResets,
        public int $currentLevel,
        public int $resultingLevel,
        public int $currentResets,
        public int $resultingResets,
        public int $currentZen,
        public int $zenCost,
        public int $resultingZen,
        public int $resultingPoints,
        public int $grandResetBonusPoints,
        public bool $clearStats,
        public InventoryPolicy $inventoryPolicy,
    ) {}

    /**
     * Converts the preview to the stable shape consumed by the account interface.
     *
     * @return array{characterName: string, eligible: bool, blockReasons: list<string>, requiredLevel: int, normalRequiredLevel: int, vipRequiredLevel: int|null, vipActive: bool, maximumResets: int, currentLevel: int, resultingLevel: int, currentResets: int, resultingResets: int, currentZen: int, zenCost: int, resultingZen: int, resultingPoints: int, grandResetBonusPoints: int, clearStats: bool, inventoryPolicy: string}
     */
    public function toClientArray(): array
    {
        $reasonCodes = [];

        foreach ($this->blockReasons as $blockReason) {
            $reasonCodes[] = $blockReason->value;
        }

        return [
            'characterName' => $this->characterName,
            'eligible' => $this->eligible,
            'blockReasons' => $reasonCodes,
            'requiredLevel' => $this->requiredLevel,
            'normalRequiredLevel' => $this->normalRequiredLevel,
            'vipRequiredLevel' => $this->vipRequiredLevel,
            'vipActive' => $this->vipActive,
            'maximumResets' => $this->maximumResets,
            'currentLevel' => $this->currentLevel,
            'resultingLevel' => $this->resultingLevel,
            'currentResets' => $this->currentResets,
            'resultingResets' => $this->resultingResets,
            'currentZen' => $this->currentZen,
            'zenCost' => $this->zenCost,
            'resultingZen' => $this->resultingZen,
            'resultingPoints' => $this->resultingPoints,
            'grandResetBonusPoints' => $this->grandResetBonusPoints,
            'clearStats' => $this->clearStats,
            'inventoryPolicy' => $this->inventoryPolicy->value,
        ];
    }
}
