<?php

namespace App\Game\Versions;

use App\Game\Rankings\EventRankingEvent;
use App\Modules\ServerModule;
use App\Reset\InventoryPolicy;
use Illuminate\Support\Str;

/**
 * Declares optional game-schema features without probing legacy tables at runtime.
 */
final readonly class GameVersionCapabilities
{
    /**
     * Creates one immutable set of version-owned persistence capabilities.
     *
     * @param  list<InventoryPolicy>|null  $resetInventoryPolicies  Reviewed inventory preservation modes; null retains all existing modes.
     * @param  list<ServerModule>|null  $availableModules  Supported modules for a staged adapter; null retains the complete legacy bundle.
     * @param  bool  $classChangeReplacesSkills  The game database itself gives another class its own starting skills, so the player must accept losing the old ones.
     * @param  bool  $vipResetRules  The schema stores VIP time, so resets can have their own VIP level and price.
     * @param  bool  $weeklyContest  The game server runs a weekly event contest and records server firsts.
     * @param  int  $maximumPasswordLength  The longest password the version's game client can type at sign-in.
     * @param  bool  $characterRename  The website may give a character another name.
     * @param  bool  $characterClassChange  The website may give a character another class.
     * @param  bool  $timedAccountBlocks  A blocked account may have an end date in bloc_expire, stored in UTC.
     * @param  list<EventRankingEvent>|null  $eventRankingEvents  Events with a public board; null offers every event of the 97d+99i board.
     * @param  int|null  $maximumLevelUpPoints  The most free points the game server can store; null leaves only the column's limit.
     * @param  bool  $personalCode  Players choose at registration the code that the game asks for before it deletes a character.
     * @param  bool  $coinExchangeWhileOnline  Credits may be exchanged for game coins while the account is in the game.
     * @param  list<string>|null  $availableRoutes  Reviewed route names for a staged adapter; null permits the complete website.
     */
    public function __construct(
        public bool $grandResets,
        public bool $characterVip,
        public bool $billingRecord,
        public bool $itemGenerator = true,
        public bool $castleSiege = false,
        public bool $masterProgression = false,
        public bool $gens = false,
        public bool $luckyCoin = false,
        public bool $readOnly = false,
        public ?array $availableRoutes = null,
        public ?array $availableModules = null,
        public ?array $resetInventoryPolicies = null,
        public ?string $schemaExtensionResource = null,
        public bool $gameCurrencyExchange = false,
        public bool $accountVip = false,
        public bool $journaledIdentityServices = false,
        public bool $nativeCredits = false,
        public bool $eventRanking = false,
        public bool $classChangeReplacesSkills = false,
        public bool $vipResetRules = false,
        public bool $weeklyContest = false,
        public int $maximumPasswordLength = 10,
        public bool $characterRename = true,
        public bool $characterClassChange = true,
        public bool $timedAccountBlocks = false,
        public ?array $eventRankingEvents = null,
        public ?int $maximumLevelUpPoints = null,
        public bool $personalCode = false,
        public bool $coinExchangeWhileOnline = false,
    ) {}

    /**
     * Returns the events the public event board offers, in the order of its filter.
     *
     * @return list<EventRankingEvent>
     */
    public function publicEventBoard(): array
    {
        return $this->eventRankingEvents ?? EventRankingEvent::interweb97d99iBoard();
    }

    /**
     * Lowers a calculated number of free points to the most the game server can store.
     *
     * The game server does the same in its own reset commands.
     */
    public function storableLevelUpPoints(int $points): int
    {
        if ($this->maximumLevelUpPoints === null) {
            return $points;
        }

        return min($points, $this->maximumLevelUpPoints);
    }

    /**
     * Reports whether a named endpoint belongs to the reviewed adapter surface.
     */
    public function allowsRoute(string $routeName): bool
    {
        if ($this->availableRoutes === null) {
            return true;
        }

        foreach ($this->availableRoutes as $pattern) {
            if (Str::is($pattern, $routeName)) {
                return true;
            }
        }

        return false;
    }
}
