<?php

namespace App\CharacterEdit;

use App\CharacterEdit\Exceptions\CharacterEditRejected;
use App\Game\Versions\CharacterStatDefinition;

/**
 * Defines the value ranges the legacy character columns can safely hold.
 *
 * The ranges guard against column overflow only; an administrator may still set
 * values that gameplay rules would never reach, which is the purpose of the editor.
 */
final class CharacterEditLimits
{
    public const int MINIMUM_LEVEL = 1;

    public const int MAXIMUM_LEVEL = 400;

    /** LevelUpPoint is a signed 32-bit column in every supported schema, unlike the 16-bit attributes. */
    public const int MAXIMUM_LEVEL_UP_POINTS = 2_147_483_647;

    public const int MAXIMUM_PK_LEVEL = 6;

    public const int MAXIMUM_PK_COUNT = 32_767;

    public const int MAXIMUM_PK_TIME = 2_000_000_000;

    public const int MAXIMUM_ZEN = 2_000_000_000;

    public const int MAXIMUM_RESETS = 32_767;

    /**
     * Rejects any requested value outside the column ranges or unknown to the class.
     *
     * @param  list<CharacterStatDefinition>  $classStats  Attributes the character's class owns.
     *
     * @throws CharacterEditRejected When a value is out of range or names an unknown attribute.
     */
    public static function assertWithinLimits(CharacterEditChanges $changes, array $classStats): void
    {
        self::assertBetween($changes->level, self::MINIMUM_LEVEL, self::MAXIMUM_LEVEL);
        self::assertBetween($changes->levelUpPoints, 0, self::MAXIMUM_LEVEL_UP_POINTS);
        self::assertBetween($changes->pkLevel, 0, self::MAXIMUM_PK_LEVEL);
        self::assertBetween($changes->pkCount, 0, self::MAXIMUM_PK_COUNT);
        self::assertBetween($changes->pkTime, 0, self::MAXIMUM_PK_TIME);
        self::assertBetween($changes->zen, 0, self::MAXIMUM_ZEN);
        self::assertBetween($changes->resets, 0, self::MAXIMUM_RESETS);
        self::assertBetween($changes->grandResets, 0, self::MAXIMUM_RESETS);

        $definitionsByKey = [];

        foreach ($classStats as $definition) {
            $definitionsByKey[$definition->key] = $definition;
        }

        foreach ($changes->stats as $statKey => $value) {
            $definition = $definitionsByKey[$statKey] ?? null;

            if ($definition === null) {
                throw new CharacterEditRejected(CharacterEditBlockReason::InvalidValue);
            }

            self::assertBetween($value, $definition->minimum, $definition->maximum);
        }
    }

    /**
     * Rejects a present value outside an inclusive range.
     */
    private static function assertBetween(?int $value, int $minimum, int $maximum): void
    {
        if ($value === null) {
            return;
        }

        if ($value < $minimum || $value > $maximum) {
            throw new CharacterEditRejected(CharacterEditBlockReason::InvalidValue);
        }
    }
}
