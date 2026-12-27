<?php

namespace App\Game\Versions\Version97d99i;

/**
 * Carries the walkable town cell a 97d+99i character returns to after a reset,
 * matching the in-game /reset command.
 */
final readonly class CharacterHomeTown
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
     * The class family is the upper nibble of Character.Class. Both cells are
     * verified walkable; Lorencia 141,127 is blocked and must not be used.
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
