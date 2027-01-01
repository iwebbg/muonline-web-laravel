<?php

namespace App\Game\Repositories;

use App\Game\Contracts\GameCurrencyBalanceRepository;
use App\Game\Contracts\LuckyCoinBalanceRepository;
use App\Game\Data\GameCurrencyBalances;
use Illuminate\Database\DatabaseManager;

/**
 * Reads the account's coins of the Season 6 server for display only.
 */
final readonly class InterwebSeason6CurrencyBalanceRepository implements GameCurrencyBalanceRepository
{
    /**
     * Creates the reader with the game connection and the Season 6 Lucky Coin reader.
     */
    public function __construct(
        private DatabaseManager $database,
        private LuckyCoinBalanceRepository $luckyCoins,
    ) {}

    /**
     * Returns zero for coins an account has never had, and no Ruud because this version has none.
     */
    public function forAccount(string $accountId): GameCurrencyBalances
    {
        $coins = $this->database
            ->connection('game')
            ->table('CashShopData')
            ->where('AccountID', $accountId)
            ->first(['WCoinC', 'WCoinP', 'GoblinPoint']);

        return new GameCurrencyBalances(
            wCoinC: (int) ($coins?->WCoinC ?? 0),
            wCoinP: (int) ($coins?->WCoinP ?? 0),
            goblinPoints: (int) ($coins?->GoblinPoint ?? 0),
            luckyCoins: $this->luckyCoins->balanceFor($accountId) ?? 0,
            ruudByCharacter: null,
        );
    }
}
