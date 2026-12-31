<?php

namespace App\Game\Rankings;

/**
 * Identifies each game event the Interweb server records, in the order the control panel lists them.
 */
enum EventRankingEvent: string
{
    case BloodCastle = 'BC';
    case DevilSquare = 'DS';
    case ChaosCastle = 'CC';
    case IllusionTemple = 'IT';
    case Sky = 'SKY';
    case TownDefence = 'TOWN';
    case WorldBoss = 'BOSS';
    case KingOfTheHill = 'KING';
    case LastSurvivor = 'SURV';
    case Infection = 'INFC';
    case Bounty = 'BNTY';
    case Race = 'RACE';
    case Find = 'FIND';
    case Quiz = 'QUIZ';

    /**
     * Returns the events of the 97d+99i board. Chaos Castle and Illusion Temple exist only in later seasons, where they
     * count in the weekly contest and have no public board.
     *
     * @return list<self>
     */
    public static function interweb97d99iBoard(): array
    {
        return [
            self::BloodCastle,
            self::DevilSquare,
            ...self::ownServerEvents(),
        ];
    }

    /**
     * Returns the events the Interweb servers invented themselves; each has one level and its own row in EventRanking.
     *
     * @return list<self>
     */
    public static function ownServerEvents(): array
    {
        return [
            self::Sky,
            self::TownDefence,
            self::WorldBoss,
            self::KingOfTheHill,
            self::LastSurvivor,
            self::Infection,
            self::Bounty,
            self::Race,
            self::Find,
            self::Quiz,
        ];
    }

    /**
     * Returns the stable lowercase key used in URLs and translations.
     */
    public function key(): string
    {
        return strtolower($this->value);
    }

    /**
     * Resolves an event from its URL key, or null when it is not an event board.
     */
    public static function fromKey(string $key): ?self
    {
        return self::tryFrom(strtoupper($key));
    }

    /**
     * Returns the selectable levels: castles or squares, or an empty list for single-level events.
     *
     * @return list<int>
     */
    public function levels(): array
    {
        return match ($this) {
            self::BloodCastle => [1, 2, 3, 4, 5, 6],
            self::DevilSquare => [1, 2, 3, 4],
            default => [],
        };
    }
}
