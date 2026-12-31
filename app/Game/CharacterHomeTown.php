<?php

namespace App\Game;

/**
 * Carries the walkable town cell a character returns to after a reset,
 * matching the in-game /reset command and the game servers' home gates:
 * elves go to Noria (gate 27), summoners to Elbeland (gate 267) and every
 * other class to Lorencia (gate 17).
 *
 * Every supported version stores the class family in the upper nibble of
 * Character.Class (0 Dark Wizard, 1 Dark Knight, 2 Elf, ... 5 Summoner).
 * Versions without summoners simply never reach that branch.
 *
 * The cells were checked as walkable in the 97d+99i, 1.0M, MUDevs S21 and
 * Interweb Season 6 server terrain files. Lorencia 141,127 is a blocked cell: a character placed
 * there cannot enter the game.
 */
final readonly class CharacterHomeTown
{
    private const ELF_CLASS_FAMILY = 2;

    private const SUMMONER_CLASS_FAMILY = 5;

    private const LORENCIA_MAP = 0;

    private const NORIA_MAP = 3;

    private const ELBELAND_MAP = 51;

    /**
     * Creates one home town destination.
     */
    public function __construct(
        public int $map,
        public int $x,
        public int $y,
    ) {}

    /**
     * Returns the home town for one legacy Character.Class value.
     */
    public static function forClassCode(int $classCode): self
    {
        $classFamily = $classCode >> 4;

        if ($classFamily === self::ELF_CLASS_FAMILY) {
            return new self(map: self::NORIA_MAP, x: 175, y: 112);
        }

        if ($classFamily === self::SUMMONER_CLASS_FAMILY) {
            return new self(map: self::ELBELAND_MAP, x: 52, y: 225);
        }

        return new self(map: self::LORENCIA_MAP, x: 137, y: 125);
    }

    /**
     * Returns the Character columns that place a character in its home town.
     *
     * @return array{MapNumber: int, MapPosX: int, MapPosY: int}
     */
    public static function columnsForClassCode(int $classCode): array
    {
        $homeTown = self::forClassCode($classCode);

        return [
            'MapNumber' => $homeTown->map,
            'MapPosX' => $homeTown->x,
            'MapPosY' => $homeTown->y,
        ];
    }
}
