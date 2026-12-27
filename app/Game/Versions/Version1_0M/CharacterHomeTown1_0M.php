<?php

namespace App\Game\Versions\Version1_0M;

/**
 * Carries the walkable town cell a 1.0M character returns to after a reset,
 * matching the in-game /reset command.
 */
final readonly class CharacterHomeTown1_0M
{
    private const ELF_CLASS_FAMILY = 2;

    private const LORENCIA_MAP = 0;

    private const NORIA_MAP = 3;

    /**
     * Creates one home town destination.
     */
    public function __construct(
        public int $map,
        public int $x,
        public int $y,
    ) {}

    /**
     * Returns Noria for elves and Lorencia for every other class family.
     *
     * The class family is the upper nibble of Character.Class. 1.0M keeps the
     * classic Lorencia and Noria layouts, so it uses the cells verified on
     * 97d+99i; Lorencia 141,127 is blocked and must not be used.
     */
    public static function forClassCode(int $classCode): self
    {
        $classFamily = $classCode >> 4;

        if ($classFamily === self::ELF_CLASS_FAMILY) {
            return new self(map: self::NORIA_MAP, x: 175, y: 112);
        }

        return new self(map: self::LORENCIA_MAP, x: 137, y: 125);
    }
}
