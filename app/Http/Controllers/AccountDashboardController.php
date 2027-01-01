<?php

namespace App\Http\Controllers;

use App\Auth\GameAccount;
use App\CharacterServices\CharacterClassChangeResolver;
use App\CharacterServices\CharacterServiceType;
use App\Economy\AccountCreditsBalanceReader;
use App\Game\AccountInGameCheck;
use App\Game\Contracts\AccountMembershipReadRepository;
use App\Game\Contracts\AccountReadRepository;
use App\Game\Contracts\BattleCoreReadRepository;
use App\Game\Contracts\GameCurrencyBalanceRepository;
use App\Game\Contracts\GensMembershipRepository;
use App\Game\Contracts\JournaledCharacterServiceRepository;
use App\Game\Contracts\LuckyCoinBalanceRepository;
use App\Game\Contracts\MasterProgressionRepository;
use App\Game\Operations\CharacterOperationStatus;
use App\Game\Versions\CharacterClassDefinition;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Http\AccountPanelConfiguration;
use App\Market\MarketListingBlockReason;
use App\Models\CharacterServiceOperation;
use App\Models\VipEntitlement;
use App\Models\VipPlan;
use App\Models\VipPurchase;
use App\Models\WebStorageItem;
use App\Modules\ModuleManager;
use App\Modules\ServerModule;
use App\Polls\PollBoard;
use App\Shop\EconomySettingReader;
use App\WebStorage\WebStorageContext;
use App\WebStorage\WebStorageItemStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Displays private character data for the authenticated MuOnline account.
 */
final class AccountDashboardController extends Controller
{
    /**
     * Creates the controller with the version-aware private account reader.
     */
    public function __construct(
        private readonly AccountReadRepository $accountReadRepository,
        private readonly ModuleManager $moduleManager,
        private readonly AccountPanelConfiguration $accountPanelConfiguration,
        private readonly GameVersionProfile $versionProfile,
        private readonly CharacterClassChangeResolver $classChangeResolver,
        private readonly EconomySettingReader $economySettingReader,
        private readonly MasterProgressionRepository $masterProgressionRepository,
        private readonly GensMembershipRepository $gensMembershipRepository,
        private readonly LuckyCoinBalanceRepository $luckyCoinBalanceRepository,
        private readonly AccountCreditsBalanceReader $creditsBalanceReader,
        private readonly PollBoard $pollBoard,
        private readonly AccountInGameCheck $accountInGameCheck,
        private readonly ?GameCurrencyBalanceRepository $currencyBalanceRepository = null,
        private readonly ?BattleCoreReadRepository $battleCoreReadRepository = null,
        private readonly ?AccountMembershipReadRepository $accountMembershipReadRepository = null,
        private readonly ?JournaledCharacterServiceRepository $journaledCharacterServiceRepository = null,
    ) {}

    /**
     * Displays only characters owned by the current authenticated account.
     */
    public function __invoke(Request $request): View
    {
        $account = $request->user();

        abort_unless($account instanceof GameAccount, 403);

        $characterEntries = $this->accountReadRepository->charactersFor($account->username);
        $masterProgressionByCharacter = $this->masterProgressionRepository->forAccount(
            $account->username,
        );
        $gensMembershipByCharacter = $this->gensMembershipRepository->forAccount(
            $account->username,
        );
        $nativeCurrencyBalances = $this->currencyBalanceRepository?->forAccount($account->username);
        $luckyCoinBalance = $nativeCurrencyBalances?->luckyCoins
            ?? $this->luckyCoinBalanceRepository->balanceFor($account->username);
        $characters = [];
        $characterNames = [];

        foreach ($characterEntries as $characterEntry) {
            $character = $characterEntry->toArray();

            if ($nativeCurrencyBalances?->ruudByCharacter !== null) {
                $character['ruud'] = $nativeCurrencyBalances->ruudByCharacter[$characterEntry->name] ?? 0;
            }
            $masterProgression = $masterProgressionByCharacter[$characterEntry->name] ?? null;
            $character['masterProgression'] = $masterProgression?->toArray();
            $gensMembership = $gensMembershipByCharacter[$characterEntry->name] ?? null;
            $character['gensMembership'] = $gensMembership?->toArray();

            if ($gensMembership !== null) {
                $character['gensMembership']['familyName'] = __(
                    'ui.account.gens_families.'.$gensMembership->family->value,
                );
            }
            $statDefinitions = [];

            foreach ($this->versionProfile->statsForClass($characterEntry->classCode) as $statDefinition) {
                $statDefinitions[] = $statDefinition->toClientArray(app()->getLocale());
            }

            $character['statDefinitions'] = $statDefinitions;
            $character['classChangeOptions'] = array_map(
                static fn (CharacterClassDefinition $definition): array => [
                    'family' => $definition->family,
                    'name' => $definition->name,
                    'classCode' => $definition->code,
                ],
                $this->classChangeResolver->optionsFor($characterEntry->classCode),
            );
            $characters[] = $character;
            $characterNames[] = $characterEntry->name;
        }

        $vipEnabled = $this->moduleManager->enabled(ServerModule::Vip)
            && $this->versionProfile->capabilities()->characterVip;
        $creditsEnabled = $this->moduleManager->enabled(ServerModule::Credits);
        $walletBalance = $vipEnabled || $creditsEnabled
            ? $this->creditsBalanceReader->balance($account->username)
            : 0;
        $vipPlanEntries = $vipEnabled
            ? VipPlan::query()
                ->available()
                ->whereNull('native_account_level')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();
        $vipPlans = [];

        foreach ($vipPlanEntries as $vipPlanEntry) {
            $vipPlans[] = [
                'id' => $vipPlanEntry->getKey(),
                'name' => $vipPlanEntry->localizedName(app()->getLocale()),
                'description' => $vipPlanEntry->localizedDescription(app()->getLocale()),
                'durationDays' => $vipPlanEntry->duration_days,
                'priceCredits' => $vipPlanEntry->price_credits,
            ];
        }

        $vipEntitlements = $vipEnabled
            ? VipEntitlement::query()
                ->where('account_id', $account->username)
                ->get()
                ->keyBy('character_name')
            : collect();
        $activeVipEntitlementCount = 0;

        foreach ($vipEntitlements as $vipEntitlement) {
            if ($vipEntitlement->expires_at->isFuture()) {
                $activeVipEntitlementCount++;
            }
        }

        $vipPurchases = $vipEnabled
            ? VipPurchase::query()
                ->where('account_id', $account->username)
                ->latest('id')
                ->limit(10)
                ->get()
            : collect();
        $gameWritesEnabled = (bool) config('game.writes_enabled', false)
            && ! (bool) config('database.connections.game.readonly', true);
        $economySettings = $this->economySettingReader->current();
        $characterServicesEnabled = $creditsEnabled
            && (
                $economySettings->characterRenameEnabled
                || $economySettings->characterClassChangeEnabled
                || $economySettings->characterResetPurchaseEnabled
                || $economySettings->characterLevelUpPointsPurchaseEnabled
            );
        $accountPanelConfiguration = $this->accountPanelConfiguration->toArray(
            writesEnabled: $gameWritesEnabled,
            csrfToken: $request->session()->token(),
        );
        $webStorageEnabled = $this->moduleManager->enabled(ServerModule::WebStorage);
        $marketEnabled = $this->moduleManager->enabled(ServerModule::Market);
        $auctionEnabled = $this->moduleManager->enabled(ServerModule::Auction);
        $webStorageItems = [];

        if ($webStorageEnabled && Schema::hasTable('web_storage_items')) {
            $accountInGame = $this->accountInGameCheck->isInGame($account->username);
            $storedItems = WebStorageItem::query()
                ->where('account_id', $account->username)
                ->where('storage_context', WebStorageContext::WebVault)
                ->whereIn('status', [
                    WebStorageItemStatus::Available,
                    WebStorageItemStatus::WithdrawalPending,
                ])
                ->latest('id')
                ->limit(100)
                ->get();

            foreach ($storedItems as $storedItem) {
                $webStorageItems[] = $this->webStorageItemForPanel($storedItem, $accountInGame);
            }
        }

        $pendingCharacterPurchases = collect();
        if ($this->journaledCharacterServiceRepository !== null && Schema::hasTable('character_service_operations')) {
            $pendingCharacterPurchases = CharacterServiceOperation::query()
                ->where('account_id', $account->username)
                ->where('status', CharacterOperationStatus::Pending)
                ->whereIn('service_type', CharacterServiceType::cases())
                ->orderBy('id')->limit(100)->get()
                ->filter(fn (CharacterServiceOperation $operation): bool => ($operation->settings_snapshot['game_profile'] ?? null) === $this->versionProfile->key());
        }

        $readOnlyGameProfile = $this->versionProfile->capabilities()->readOnly;
        $allowedSections = $readOnlyGameProfile ? ['overview', 'inventory', 'vaults'] : [
            'overview',
            'inventory',
            'stats',
            'stat-reset',
            'pk-clear',
            'move-to-town',
            'reset',
            'grand-reset',
            'vaults',
        ];

        if ($characterServicesEnabled) {
            $allowedSections[] = 'services';
        }
        $requestedSection = $request->string('tab')->toString();
        $requestedCharacter = $request->string('character')->toString();
        $requestedCharacterService = $request->string('service')->toString();
        $initialSection = in_array($requestedSection, $allowedSections, true)
            ? $requestedSection
            : 'overview';
        $availableCharacterServices = [];

        if ($creditsEnabled && $economySettings->characterRenameEnabled) {
            $availableCharacterServices[] = 'rename';
        }

        if ($creditsEnabled && $economySettings->characterClassChangeEnabled) {
            $availableCharacterServices[] = 'class-change';
        }

        if ($creditsEnabled && $economySettings->characterResetPurchaseEnabled) {
            $availableCharacterServices[] = 'buy-resets';
        }

        if ($creditsEnabled && $economySettings->characterLevelUpPointsPurchaseEnabled) {
            $availableCharacterServices[] = 'buy-level-up-points';
        }

        if ($characterNames === [] && ! $readOnlyGameProfile) {
            $initialSection = 'vaults';
        }

        $accountPanelConfiguration['initialSection'] = $initialSection;
        $accountPanelConfiguration['initialCharacter'] = in_array($requestedCharacter, $characterNames, true)
            ? $requestedCharacter
            : ($characterNames[0] ?? null);
        $accountPanelConfiguration['initialCharacterService'] = in_array(
            $requestedCharacterService,
            $availableCharacterServices,
            true,
        ) ? $requestedCharacterService : null;
        $accountPanelConfiguration['initialCharacterRenameName'] = $request->old('new_name', '');
        $accountPanelConfiguration['initialCharacterClassFamily'] = $request->old('target_family', '');
        $accountPanelConfiguration['initialCharacterResetPackageCount'] = $request->old('package_count', 1);
        $accountPanelConfiguration['initialCharacterLevelUpPointsPackageCount'] = $request->old('package_count', 1);
        $accountPanelConfiguration['webStorageEnabled'] = $webStorageEnabled;
        $accountPanelConfiguration['marketEnabled'] = $marketEnabled;
        $accountPanelConfiguration['auctionEnabled'] = $auctionEnabled;
        $accountPanelConfiguration['webStorageStoreUrl'] = route('account.web-storage.store');
        $accountPanelConfiguration['marketListingStoreUrl'] = route('market.listings.store');
        $accountPanelConfiguration['webStorageItems'] = $webStorageItems;

        return view('account.dashboard', [
            'account' => $account,
            'pollCard' => $this->pollBoard->cardFor($account),
            'characters' => $characters,
            'walletBalance' => $walletBalance,
            'luckyCoinBalance' => $luckyCoinBalance,
            'nativeCurrencyBalances' => $nativeCurrencyBalances,
            'battleCore' => $this->battleCoreReadRepository?->forAccount($account->username),
            'pendingCharacterPurchases' => $pendingCharacterPurchases,
            'nativeIdentityServices' => $this->versionProfile->capabilities()->journaledIdentityServices,
            'classChangeReplacesSkills' => $this->versionProfile->capabilities()->classChangeReplacesSkills,
            'characterClassDefinitions' => collect($this->versionProfile->classes())->keyBy('code'),
            'nativeAccountMembership' => $this->accountMembershipReadRepository?->forAccount($account->username),
            'vipPlans' => $vipPlans,
            'vipEntitlements' => $vipEntitlements,
            'activeVipEntitlementCount' => $activeVipEntitlementCount,
            'vipPurchases' => $vipPurchases,
            'vipIdempotencyKey' => (string) Str::uuid(),
            'vipEnabled' => $vipEnabled,
            'gameWritesEnabled' => $gameWritesEnabled,
            'readOnlyGameProfile' => $readOnlyGameProfile,
            'accountPanelConfiguration' => $accountPanelConfiguration,
            'economySettings' => $economySettings,
            'characterServicesEnabled' => $characterServicesEnabled,
            'characterRenameIdempotencyKey' => (string) Str::uuid(),
            'characterClassChangeIdempotencyKey' => (string) Str::uuid(),
            'characterResetPurchaseIdempotencyKey' => (string) Str::uuid(),
            'characterLevelUpPointsPurchaseIdempotencyKey' => (string) Str::uuid(),
        ]);
    }

    /**
     * Shapes one web vault item for the account panel.
     *
     * A withdrawal that is still waiting has no action and carries a notice, so
     * the player knows the item is safe. The game server holds it back while the
     * account is in the game. While the player is in the game no new withdrawal
     * can start either, and the item says why.
     *
     * @return array{publicId: string, item: array<string, mixed>, withdrawUrl: string|null, pendingNotice: string|null}
     */
    private function webStorageItemForPanel(WebStorageItem $storedItem, bool $accountInGame): array
    {
        if ($storedItem->status === WebStorageItemStatus::Available && $accountInGame) {
            return [
                'publicId' => $storedItem->public_id,
                'item' => $storedItem->item_snapshot,
                'withdrawUrl' => null,
                'pendingNotice' => __('ui.web_storage.account_in_game'),
            ];
        }

        if ($storedItem->status !== WebStorageItemStatus::WithdrawalPending) {
            return [
                'publicId' => $storedItem->public_id,
                'item' => $storedItem->item_snapshot,
                'withdrawUrl' => route('account.web-storage.destroy', $storedItem),
                'pendingNotice' => null,
            ];
        }

        $waitsForLogout = $storedItem->last_sync_error === MarketListingBlockReason::CharacterOnline->value;
        $pendingNotice = $waitsForLogout
            ? __('ui.web_storage.withdrawal_waiting_for_logout')
            : __('ui.web_storage.withdraw_pending');

        return [
            'publicId' => $storedItem->public_id,
            'item' => $storedItem->item_snapshot,
            'withdrawUrl' => null,
            'pendingNotice' => $pendingNotice,
        ];
    }
}
