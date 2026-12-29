<?php

use App\Admin\Authorization\AdministratorPermission;
use App\Http\Controllers\Account\AccountCredentialController;
use App\Http\Controllers\Account\AccountDeletionRequestController;
use App\Http\Controllers\Account\AccountSecurityController;
use App\Http\Controllers\Account\AuctionBidController;
use App\Http\Controllers\Account\CharacterClassChangeController;
use App\Http\Controllers\Account\CharacterGrandResetController;
use App\Http\Controllers\Account\CharacterLevelUpPointsPurchaseController;
use App\Http\Controllers\Account\CharacterMoveController;
use App\Http\Controllers\Account\CharacterPkClearController;
use App\Http\Controllers\Account\CharacterRenameController;
use App\Http\Controllers\Account\CharacterResetController;
use App\Http\Controllers\Account\CharacterResetPurchaseController;
use App\Http\Controllers\Account\CharacterStatAllocationController;
use App\Http\Controllers\Account\CharacterStatResetController;
use App\Http\Controllers\Account\CreditController;
use App\Http\Controllers\Account\CreditItemExchangeController;
use App\Http\Controllers\Account\CreditPaymentCancelController;
use App\Http\Controllers\Account\CreditPaymentReturnController;
use App\Http\Controllers\Account\CreditPurchaseController;
use App\Http\Controllers\Account\GeneratedItemPurchaseController;
use App\Http\Controllers\Account\GrandResetPreviewController;
use App\Http\Controllers\Account\InviteController;
use App\Http\Controllers\Account\ItemGeneratorController;
use App\Http\Controllers\Account\ItemStorageController;
use App\Http\Controllers\Account\JewelBankController;
use App\Http\Controllers\Account\JewelBankWithdrawalController;
use App\Http\Controllers\Account\MarketListingController;
use App\Http\Controllers\Account\MarketPurchaseController;
use App\Http\Controllers\Account\MoveToTownPreviewController;
use App\Http\Controllers\Account\NativeAccountServiceController;
use App\Http\Controllers\Account\OnlineTimeClaimController;
use App\Http\Controllers\Account\PkClearPreviewController;
use App\Http\Controllers\Account\ResetPreviewController;
use App\Http\Controllers\Account\RevolutTagPaymentController;
use App\Http\Controllers\Account\RewardController;
use App\Http\Controllers\Account\ShopPurchaseController;
use App\Http\Controllers\Account\StatAllocationPreviewController;
use App\Http\Controllers\Account\StatResetPreviewController;
use App\Http\Controllers\Account\VipPurchaseController;
use App\Http\Controllers\Account\VoteClaimController;
use App\Http\Controllers\Account\WebStorageController;
use App\Http\Controllers\Account\ZenBankController;
use App\Http\Controllers\AccountDashboardController;
use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\AuthenticatedSessionController as AdminAuthenticatedSessionController;
use App\Http\Controllers\Admin\CharacterEditController;
use App\Http\Controllers\Admin\CharacterRuleProfileController;
use App\Http\Controllers\Admin\CreditExchangeOfferController;
use App\Http\Controllers\Admin\CreditPackageController;
use App\Http\Controllers\Admin\CreditPaymentController;
use App\Http\Controllers\Admin\CreditPaymentReviewController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DownloadController as AdminDownloadController;
use App\Http\Controllers\Admin\EconomyRecoveryController;
use App\Http\Controllers\Admin\EconomySettingController;
use App\Http\Controllers\Admin\EventScheduleController;
use App\Http\Controllers\Admin\GameCurrencyExchangeRateController;
use App\Http\Controllers\Admin\GameMasterController;
use App\Http\Controllers\Admin\GameServerController;
use App\Http\Controllers\Admin\HallOfFameController;
use App\Http\Controllers\Admin\InviteRewardController;
use App\Http\Controllers\Admin\InviteSettingController;
use App\Http\Controllers\Admin\ItemGrantAccountController;
use App\Http\Controllers\Admin\ItemGrantController;
use App\Http\Controllers\Admin\MarketController as AdminMarketController;
use App\Http\Controllers\Admin\MarketingCampaignController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\ModuleProfileController;
use App\Http\Controllers\Admin\MuDevsSeason21WarehouseController;
use App\Http\Controllers\Admin\NewsPostController as AdminNewsPostController;
use App\Http\Controllers\Admin\PollController as AdminPollController;
use App\Http\Controllers\Admin\ShopOfferController as AdminShopOfferController;
use App\Http\Controllers\Admin\ShopRewardGrantController;
use App\Http\Controllers\Admin\SocialLinkController;
use App\Http\Controllers\Admin\VipPlanController;
use App\Http\Controllers\Admin\VoteClaimController as AdminVoteClaimController;
use App\Http\Controllers\Admin\VoteClaimReviewController;
use App\Http\Controllers\Admin\VoteSiteController;
use App\Http\Controllers\Admin\WalletController;
use App\Http\Controllers\Admin\WebsiteSettingController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GameAccountActivationController;
use App\Http\Controllers\Auth\GameAccountActivationLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredAccountController;
use App\Http\Controllers\CharacterProfileController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\GuildProfileController;
use App\Http\Controllers\InviteLinkController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\MarketingUnsubscribeController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PollVoteController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\RankingsController;
use App\Http\Controllers\ReadinessController;
use App\Http\Controllers\ServerStatusController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\VoteController;
use App\Http\Controllers\WeeklyContestController;
use App\Http\Middleware\SetLocale;
use App\Modules\ServerModule;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', [PreviewController::class, 'home'])
    ->name('home');

Route::get('/ready', ReadinessController::class)
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        SetLocale::class,
    ])
    ->name('ready');

Route::get('/server/status', ServerStatusController::class)
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        SetLocale::class,
    ])
    ->middleware('throttle:server-status')
    ->name('server.status');

Route::get('/marketing/unsubscribe/{marketingCampaignRecipient}', [MarketingUnsubscribeController::class, 'show'])
    ->middleware('signed')
    ->name('marketing.unsubscribe');
Route::post('/marketing/unsubscribe/{marketingCampaignRecipient}', [MarketingUnsubscribeController::class, 'store'])
    ->withoutMiddleware(PreventRequestForgery::class)
    ->middleware(['signed', 'throttle:20,1'])
    ->name('marketing.unsubscribe.store');

Route::post('/payments/webhooks/{provider}', PaymentWebhookController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->middleware('demo:blocked')
    ->whereIn('provider', ['stripe', 'paypal', 'revolut'])
    ->name('payments.webhooks');

Route::get('/rankings/data', [RankingsController::class, 'data'])
    ->name('rankings.data');
Route::get('/rankings', RankingsController::class)
    ->name('rankings');
Route::get('/rankings/contest', [WeeklyContestController::class, 'current'])
    ->name('rankings.contest');
Route::get('/rankings/weeks', [WeeklyContestController::class, 'weeks'])
    ->name('rankings.weeks.index');
Route::get('/rankings/weeks/{week}', [WeeklyContestController::class, 'week'])
    ->where('week', '[0-9]{1,9}')
    ->name('rankings.weeks.show');
Route::get('/rankings/hall-of-fame', [WeeklyContestController::class, 'hallOfFame'])
    ->name('rankings.hall-of-fame');
Route::get('/events', [PreviewController::class, 'events'])
    ->name('events.index');
Route::get('/characters/{characterName}', CharacterProfileController::class)
    ->where('characterName', '[A-Za-z0-9_-]{1,10}')
    ->name('characters.show');
Route::get('/guilds/{guildName}', GuildProfileController::class)
    ->where('guildName', '[^/]{1,50}')
    ->name('guilds.show');

Route::get('/r/{code}', InviteLinkController::class)
    ->where('code', '[A-Za-z0-9]{1,16}')
    ->middleware('throttle:30,1')
    ->name('invites.accept');

Route::get('/news', [NewsController::class, 'index'])
    ->name('news.index');
Route::get('/news/{slug}', [NewsController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('news.show');

Route::get('/guides', [GuideController::class, 'index'])
    ->name('guides.index');
Route::get('/guides/{slug}', [GuideController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('guides.show');

Route::get('/pages/{slug}', PageController::class)
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('pages.show');

Route::get('/downloads', DownloadController::class)
    ->name('downloads.index');

Route::get('/market', MarketController::class)
    ->middleware('module.enabled:'.ServerModule::Market->value)
    ->name('market.index');
Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
    ->middleware('module.enabled:'.ServerModule::PasswordRecovery->value)
    ->name('password.request');
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware([
        'demo:blocked',
        'module.enabled:'.ServerModule::PasswordRecovery->value,
        'throttle:password-recovery-link',
    ])
    ->name('password.email');
Route::get('/reset-password/{account}/{token}', [NewPasswordController::class, 'create'])
    ->middleware('module.enabled:'.ServerModule::PasswordRecovery->value)
    ->where('account', '[A-Za-z0-9_-]{4,10}')
    ->where('token', '[A-Za-z0-9]{64}')
    ->name('password.reset');
Route::post('/reset-password', [NewPasswordController::class, 'store'])
    ->middleware([
        'demo:blocked',
        'module.enabled:'.ServerModule::PasswordRecovery->value,
        'throttle:password-recovery-reset',
    ])
    ->name('password.update');

Route::get('/activate-account/{account}/{token}', GameAccountActivationController::class)
    ->middleware('demo:blocked')
    ->where('account', '[A-Za-z0-9_-]{4,10}')
    ->where('token', '[A-Za-z0-9]{64}')
    ->name('account.activation');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredAccountController::class, 'create'])
        ->middleware('module.enabled:'.ServerModule::Registration->value)
        ->name('register');
    Route::post('/register', [RegisteredAccountController::class, 'store'])
        ->middleware([
            'demo:blocked',
            'module.enabled:'.ServerModule::Registration->value,
            'throttle:registration',
        ])
        ->name('register.store');
    Route::get('/activate-account', [GameAccountActivationLinkController::class, 'create'])
        ->name('account.activation.request');
    Route::post('/activate-account', [GameAccountActivationLinkController::class, 'store'])
        ->middleware(['demo:blocked', 'throttle:account-activation-link'])
        ->name('account.activation.email');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware(['auth', 'demo:account'])->group(function (): void {
    Route::get('/account', AccountDashboardController::class)
        ->name('account.dashboard');
    Route::post('/polls/{poll}/votes', PollVoteController::class)
        ->middleware(['demo:blocked', 'throttle:poll-vote'])
        ->name('polls.votes.store');
    Route::get('/account/credits', CreditController::class)
        ->middleware('module.enabled:'.ServerModule::Credits->value)
        ->name('account.credits.index');
    Route::post('/account/credits/item-exchanges', CreditItemExchangeController::class)
        ->middleware(['demo:blocked', 'module.enabled:'.ServerModule::Credits->value, 'throttle:credit-earning'])
        ->name('account.credit-item-exchanges.store');
    Route::post('/account/credits/online-time-claims', OnlineTimeClaimController::class)
        ->middleware(['demo:blocked', 'module.enabled:'.ServerModule::Credits->value, 'throttle:credit-earning'])
        ->name('account.online-time-claims.store');
    Route::post('/account/credits/packages/{creditPackage}/purchase', CreditPurchaseController::class)
        ->middleware(['demo:blocked', 'module.enabled:'.ServerModule::Credits->value, 'throttle:credit-purchase'])
        ->name('account.credit-packages.purchase');
    Route::get('/account/credits/payments/{creditPayment}/return', CreditPaymentReturnController::class)
        ->middleware(['demo:blocked', 'module.enabled:'.ServerModule::Credits->value, 'throttle:credit-purchase'])
        ->name('account.credit-payments.return');
    Route::get('/account/credits/payments/{creditPayment}/cancel', CreditPaymentCancelController::class)
        ->middleware(['demo:blocked', 'module.enabled:'.ServerModule::Credits->value, 'throttle:credit-purchase'])
        ->name('account.credit-payments.cancel');
    Route::get('/account/credits/payments/{creditPayment}/revolut-tag', RevolutTagPaymentController::class)
        ->middleware('module.enabled:'.ServerModule::Credits->value)
        ->name('account.revolut-tag.show');
    Route::get('/account/rewards', [RewardController::class, 'index'])
        ->middleware('module.enabled:'.ServerModule::Rewards->value)
        ->name('account.rewards.index');
    Route::post('/account/rewards/{accountReward}/open', [RewardController::class, 'open'])
        ->middleware([
            'module.enabled:'.ServerModule::Rewards->value,
            'module.enabled:'.ServerModule::MysteryBoxes->value,
            'throttle:shop-reward',
        ])
        ->name('account.rewards.open');
    Route::post('/account/rewards/{accountReward}/deliver', [RewardController::class, 'deliver'])
        ->middleware([
            'module.enabled:'.ServerModule::Rewards->value,
            'throttle:shop-reward',
        ])
        ->name('account.rewards.deliver');
    Route::get('/account/shop/items', [ShopController::class, 'items'])
        ->middleware('module.enabled:'.ServerModule::WebShop->value)
        ->name('shop.items.index');
    Route::get('/account/shop/mystery-boxes', [ShopController::class, 'mysteryBoxes'])
        ->middleware('module.enabled:'.ServerModule::MysteryBoxes->value)
        ->name('shop.mystery-boxes.index');
    Route::get('/account/shop/item-generator', ItemGeneratorController::class)
        ->middleware('module.enabled:'.ServerModule::ItemGenerator->value)
        ->name('account.item-generator.index');
    Route::post('/account/shop/item-generator', GeneratedItemPurchaseController::class)
        ->middleware([
            'module.enabled:'.ServerModule::ItemGenerator->value,
            'module.enabled:'.ServerModule::Rewards->value,
            'throttle:shop-purchase',
        ])
        ->name('account.item-generator.purchase');
    Route::post('/account/shop/items/{shopOffer}/purchase', ShopPurchaseController::class)
        ->middleware([
            'module.enabled:'.ServerModule::WebShop->value,
            'module.enabled:'.ServerModule::Rewards->value,
            'throttle:shop-purchase',
        ])
        ->name('shop.items.purchase');
    Route::post('/account/shop/mystery-boxes/{shopOffer}/purchase', ShopPurchaseController::class)
        ->middleware([
            'module.enabled:'.ServerModule::MysteryBoxes->value,
            'module.enabled:'.ServerModule::Rewards->value,
            'throttle:shop-purchase',
        ])
        ->name('shop.mystery-boxes.purchase');
    Route::get('/account/votes', VoteController::class)
        ->middleware('module.enabled:'.ServerModule::VoteRewards->value)
        ->name('account.votes.index');
    Route::post('/account/votes/{voteSite}/claims', VoteClaimController::class)
        ->middleware([
            'module.enabled:'.ServerModule::VoteRewards->value,
            'throttle:vote-claim',
        ])
        ->name('account.votes.claims.store');
    Route::get('/account/invites', InviteController::class)
        ->name('account.invites.index');
    Route::get('/account/security', AccountSecurityController::class)
        ->middleware('module.enabled:'.ServerModule::AccountSecurity->value)
        ->name('account.security.index');
    Route::put('/account/credentials', [AccountCredentialController::class, 'update'])
        ->middleware([
            'demo:blocked',
            'module.enabled:'.ServerModule::AccountSecurity->value,
            'throttle:account-credentials',
        ])
        ->name('account.credentials.update');
    Route::post('/account/deletion-requests', [AccountDeletionRequestController::class, 'store'])
        ->middleware([
            'demo:blocked',
            'module.enabled:'.ServerModule::AccountSecurity->value,
            'throttle:account-deletion',
        ])
        ->name('account.deletion-requests.store');
    Route::post('/account/deletion-requests/confirm', [AccountDeletionRequestController::class, 'confirm'])
        ->middleware([
            'demo:blocked',
            'module.enabled:'.ServerModule::AccountSecurity->value,
            'throttle:account-deletion',
        ])
        ->name('account.deletion-requests.confirm');
    Route::post('/account/reset-preview', ResetPreviewController::class)
        ->middleware('throttle:reset-preview')
        ->name('account.reset-preview');
    Route::post('/account/character-reset', CharacterResetController::class)
        ->middleware('throttle:character-reset')
        ->name('account.character-reset');
    Route::post('/account/grand-reset-preview', GrandResetPreviewController::class)
        ->middleware('throttle:grand-reset-preview')
        ->name('account.grand-reset-preview');
    Route::post('/account/character-grand-reset', CharacterGrandResetController::class)
        ->middleware('throttle:grand-reset')
        ->name('account.character-grand-reset');
    Route::post('/account/stat-allocation-preview', StatAllocationPreviewController::class)
        ->middleware('throttle:stat-allocation-preview')
        ->name('account.stat-allocation-preview');
    Route::post('/account/stat-allocations', CharacterStatAllocationController::class)
        ->middleware('throttle:stat-allocation')
        ->name('account.stat-allocations.store');
    Route::post('/account/stat-reset-preview', StatResetPreviewController::class)
        ->middleware('throttle:stat-reset-preview')
        ->name('account.stat-reset-preview');
    Route::post('/account/character-stat-reset', CharacterStatResetController::class)
        ->middleware('throttle:stat-reset')
        ->name('account.character-stat-reset');
    Route::post('/account/pk-clear-preview', PkClearPreviewController::class)
        ->middleware('throttle:pk-clear-preview')
        ->name('account.pk-clear-preview');
    Route::post('/account/character-pk-clear', CharacterPkClearController::class)
        ->middleware('throttle:pk-clear')
        ->name('account.character-pk-clear');
    Route::post('/account/move-to-town-preview', MoveToTownPreviewController::class)
        ->middleware('throttle:move-to-town-preview')
        ->name('account.move-to-town-preview');
    Route::post('/account/character-move', CharacterMoveController::class)
        ->middleware('throttle:move-to-town')
        ->name('account.character-move');
    Route::post('/account/character-rename', CharacterRenameController::class)
        ->middleware([
            'demo:blocked',
            'module.enabled:'.ServerModule::Credits->value,
            'throttle:character-service',
        ])
        ->name('account.character-rename');
    Route::post('/account/character-class-change', CharacterClassChangeController::class)
        ->middleware([
            'demo:blocked',
            'module.enabled:'.ServerModule::Credits->value,
            'throttle:character-service',
        ])
        ->name('account.character-class-change');
    Route::post('/account/character-reset-purchases', CharacterResetPurchaseController::class)
        ->middleware([
            'demo:blocked',
            'module.enabled:'.ServerModule::Credits->value,
            'throttle:character-service',
        ])
        ->name('account.character-reset-purchases.store');
    Route::post('/account/character-level-up-points-purchases', CharacterLevelUpPointsPurchaseController::class)
        ->middleware([
            'demo:blocked',
            'module.enabled:'.ServerModule::Credits->value,
            'throttle:character-service',
        ])
        ->name('account.character-level-up-points-purchases.store');
    Route::post('/account/item-storage', ItemStorageController::class)
        ->middleware('throttle:item-storage')
        ->name('account.item-storage');
    Route::middleware('native.account-services')->group(function (): void {
        Route::get('/account/game-services', [NativeAccountServiceController::class, 'index'])
            ->name('account.native-services.index');
        Route::post('/account/game-services/exchange', [NativeAccountServiceController::class, 'exchange'])
            ->middleware(['demo:blocked', 'module.enabled:'.ServerModule::GameCurrencyExchange->value, 'module.enabled:'.ServerModule::Credits->value, 'throttle:character-service'])
            ->name('account.native-services.exchange');
        Route::post('/account/game-services/vip', [NativeAccountServiceController::class, 'vip'])
            ->middleware(['demo:blocked', 'module.enabled:'.ServerModule::Vip->value, 'module.enabled:'.ServerModule::Credits->value, 'throttle:vip-purchase'])
            ->name('account.native-services.vip');
        Route::post('/account/game-services/purchases/{purchase}/resume', [NativeAccountServiceController::class, 'resume'])
            ->middleware(['demo:blocked', 'throttle:character-service'])->name('account.native-services.resume');
    });

    Route::post('/account/vip-purchases', VipPurchaseController::class)
        ->middleware([
            'module.enabled:'.ServerModule::Vip->value,
            'throttle:vip-purchase',
        ])
        ->name('account.vip-purchases.store');
    Route::get('/account/web-storage', [WebStorageController::class, 'index'])
        ->middleware('module.enabled:'.ServerModule::WebStorage->value)
        ->name('account.web-storage.index');
    Route::post('/account/web-storage', [WebStorageController::class, 'store'])
        ->middleware([
            'module.enabled:'.ServerModule::WebStorage->value,
            'throttle:web-storage',
        ])
        ->name('account.web-storage.store');
    Route::delete('/account/web-storage/{webStorageItem}', [WebStorageController::class, 'destroy'])
        ->middleware([
            'module.enabled:'.ServerModule::WebStorage->value,
            'throttle:web-storage',
        ])
        ->name('account.web-storage.destroy');
    Route::get('/account/jewel-bank', [JewelBankController::class, 'index'])
        ->middleware('module.enabled:'.ServerModule::JewelBank->value)
        ->name('account.jewel-bank.index');
    Route::post('/account/jewel-bank', [JewelBankController::class, 'store'])
        ->middleware([
            'module.enabled:'.ServerModule::JewelBank->value,
            'throttle:jewel-bank',
        ])
        ->name('account.jewel-bank.store');
    Route::post('/account/jewel-bank/withdrawals', [JewelBankWithdrawalController::class, 'store'])
        ->middleware([
            'module.enabled:'.ServerModule::JewelBank->value,
            'throttle:jewel-bank',
        ])
        ->name('account.jewel-bank.withdrawals.store');
    Route::delete('/account/jewel-bank/{webStorageItem}', [JewelBankController::class, 'destroy'])
        ->middleware([
            'module.enabled:'.ServerModule::JewelBank->value,
            'throttle:jewel-bank',
        ])
        ->name('account.jewel-bank.destroy');
    Route::get('/account/zen-bank', [ZenBankController::class, 'index'])
        ->middleware('module.enabled:'.ServerModule::ZenBank->value)
        ->name('account.zen-bank.index');
    Route::post('/account/zen-bank', [ZenBankController::class, 'store'])
        ->middleware([
            'module.enabled:'.ServerModule::ZenBank->value,
            'throttle:zen-bank',
        ])
        ->name('account.zen-bank.store');
    Route::post('/market/listings', [MarketListingController::class, 'store'])
        ->middleware([
            'module.enabled:'.ServerModule::Market->value,
            'throttle:market-listing',
        ])
        ->name('market.listings.store');
    Route::delete('/market/listings/{marketListing}', [MarketListingController::class, 'destroy'])
        ->middleware([
            'module.enabled:'.ServerModule::Market->value,
            'throttle:market-listing',
        ])
        ->name('market.listings.destroy');
    Route::post('/market/listings/{marketListing}/purchase', MarketPurchaseController::class)
        ->middleware([
            'module.enabled:'.ServerModule::Market->value,
            'throttle:market-purchase',
        ])
        ->name('market.listings.purchase');
    Route::post('/market/listings/{marketListing}/bids', AuctionBidController::class)
        ->middleware([
            'module.enabled:'.ServerModule::Market->value,
            'module.enabled:'.ServerModule::Auction->value,
            'throttle:auction-bid',
        ])
        ->name('market.listings.bids.store');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('/login', [AdminAuthenticatedSessionController::class, 'create'])
            ->name('login');
        Route::post('/login', [AdminAuthenticatedSessionController::class, 'store'])
            ->middleware('throttle:admin-login')
            ->name('login.store');
    });

    Route::middleware(['auth:admin', 'admin.active', 'auth.session', 'demo:unsafe'])->group(function (): void {
        Route::view('/support', 'admin.support')->name('support');
        Route::get('/s21-warehouse', MuDevsSeason21WarehouseController::class)
            ->middleware('admin.permission:'.AdministratorPermission::ManageSettings->value)
            ->name('s21-warehouse');
        Route::get('/', AdminDashboardController::class)
            ->name('dashboard');
        Route::get('/audit-log', AdminAuditLogController::class)
            ->middleware('admin.permission:'.AdministratorPermission::ViewAuditLog->value)
            ->name('audit-log');
        Route::get('/moderation', [ModerationController::class, 'index'])
            ->name('moderation');
        Route::get('/economy/wallet', [WalletController::class, 'index'])
            ->middleware('admin.permission:'.AdministratorPermission::ManageEconomy->value)
            ->name('wallet.index');
        Route::post('/economy/wallet', [WalletController::class, 'store'])
            ->middleware([
                'admin.permission:'.AdministratorPermission::ManageEconomy->value,
                'throttle:admin-wallet',
            ])
            ->name('wallet.store');
        Route::middleware('admin.permission:'.AdministratorPermission::ManageEconomy->value)
            ->group(function (): void {
                Route::get('/economy/settings', [EconomySettingController::class, 'edit'])
                    ->name('economy-settings.edit');
                Route::put('/economy/settings', [EconomySettingController::class, 'update'])
                    ->name('economy-settings.update');
                Route::post('/economy/credit-exchange-offers', [CreditExchangeOfferController::class, 'store'])
                    ->name('credit-exchange-offers.store');
                Route::put('/economy/credit-exchange-offers/{creditExchangeOffer}', [CreditExchangeOfferController::class, 'update'])
                    ->name('credit-exchange-offers.update');
                Route::delete('/economy/credit-exchange-offers/{creditExchangeOffer}', [CreditExchangeOfferController::class, 'destroy'])
                    ->name('credit-exchange-offers.destroy');
                Route::middleware('native.account-services')->group(function (): void {
                    Route::get('/economy/game-currency-rates', [GameCurrencyExchangeRateController::class, 'index'])
                        ->name('game-currency-rates.index');
                    Route::put('/economy/game-currency-rates/{rate}', [GameCurrencyExchangeRateController::class, 'update'])
                        ->name('game-currency-rates.update');
                });
                Route::get('/economy/vip-plans', [VipPlanController::class, 'index'])
                    ->name('vip-plans.index');
                Route::post('/economy/vip-plans', [VipPlanController::class, 'store'])
                    ->name('vip-plans.store');
                Route::put('/economy/vip-plans/{vipPlan}', [VipPlanController::class, 'update'])
                    ->name('vip-plans.update');
                Route::delete('/economy/vip-plans/{vipPlan}', [VipPlanController::class, 'destroy'])
                    ->name('vip-plans.destroy');
                Route::get('/economy/credit-packages', [CreditPackageController::class, 'index'])
                    ->name('credit-packages.index');
                Route::post('/economy/credit-packages', [CreditPackageController::class, 'store'])
                    ->name('credit-packages.store');
                Route::put('/economy/credit-packages/{creditPackage}', [CreditPackageController::class, 'update'])
                    ->name('credit-packages.update');
                Route::delete('/economy/credit-packages/{creditPackage}', [CreditPackageController::class, 'destroy'])
                    ->name('credit-packages.destroy');
                Route::get('/economy/credit-purchases', CreditPaymentController::class)
                    ->name('credit-payments.index');
                Route::post('/economy/credit-purchases/{creditPayment}/revolut-tag-confirmation', App\Http\Controllers\Admin\RevolutTagPaymentController::class)
                    ->middleware('throttle:admin-wallet')
                    ->name('credit-payments.confirm-revolut-tag');
                Route::post('/economy/credit-purchases/{creditPayment}/approval', [CreditPaymentReviewController::class, 'approve'])
                    ->middleware('throttle:admin-wallet')
                    ->name('credit-payments.approve');
                Route::post('/economy/credit-purchases/{creditPayment}/cancellation', [CreditPaymentReviewController::class, 'cancel'])
                    ->middleware('throttle:admin-wallet')
                    ->name('credit-payments.cancel');
                Route::get('/economy/votes', [VoteSiteController::class, 'index'])
                    ->name('vote-sites.index');
                Route::get('/economy/votes/history', [AdminVoteClaimController::class, 'index'])
                    ->name('vote-claims.index');
                Route::post('/economy/votes', [VoteSiteController::class, 'store'])
                    ->name('vote-sites.store');
                Route::put('/economy/votes/{voteSite}', [VoteSiteController::class, 'update'])
                    ->name('vote-sites.update');
                Route::delete('/economy/votes/{voteSite}', [VoteSiteController::class, 'destroy'])
                    ->name('vote-sites.destroy');
                Route::post('/economy/vote-claims/{voteClaim}/review', VoteClaimReviewController::class)
                    ->middleware('throttle:admin-vote-review')
                    ->name('vote-claims.review');
                Route::get('/economy/invite-settings', [InviteSettingController::class, 'edit'])
                    ->name('invite-settings.edit');
                Route::put('/economy/invite-settings', [InviteSettingController::class, 'update'])
                    ->name('invite-settings.update');
                Route::get('/economy/invites', [InviteRewardController::class, 'index'])
                    ->name('invites.index');
                Route::post('/economy/invites/{referral}/reject', [InviteRewardController::class, 'rejectReferral'])
                    ->middleware('throttle:admin-vote-review')
                    ->name('invites.reject');
                Route::post('/economy/welcome-bonuses/{welcomeBonus}/reject', [InviteRewardController::class, 'rejectWelcomeBonus'])
                    ->middleware('throttle:admin-vote-review')
                    ->name('welcome-bonuses.reject');
                Route::get('/economy/market', [AdminMarketController::class, 'index'])
                    ->name('market.index');
                Route::resource('/economy/shop-offers', AdminShopOfferController::class)
                    ->except(['show']);
                Route::post('/economy/shop-offers/{shopOffer}/grants', ShopRewardGrantController::class)
                    ->middleware('throttle:admin-item-grant')
                    ->name('shop-offers.grants.store');
                Route::post('/economy/market/{marketListing}/retry', [AdminMarketController::class, 'retry'])
                    ->middleware('throttle:admin-market')
                    ->name('market.retry');
                Route::get('/economy/recovery', [EconomyRecoveryController::class, 'index'])
                    ->name('economy-recovery.index');
                Route::post('/economy/recovery/storage/{webStorageItem}', [EconomyRecoveryController::class, 'retryStorage'])
                    ->middleware('throttle:admin-economy-recovery')
                    ->name('economy-recovery.storage.retry');
                Route::post('/economy/recovery/zen/{zenBankOperation}', [EconomyRecoveryController::class, 'retryZen'])
                    ->middleware('throttle:admin-economy-recovery')
                    ->name('economy-recovery.zen.retry');
                Route::post('/economy/market/{marketListing}/return', [AdminMarketController::class, 'returnItem'])
                    ->middleware('throttle:admin-market')
                    ->name('market.return');
            });
        Route::get('/character-edit', [CharacterEditController::class, 'show'])
            ->middleware('admin.permission:'.AdministratorPermission::EditCharacters->value)
            ->name('character-edit');
        Route::post('/character-edit', [CharacterEditController::class, 'update'])
            ->middleware([
                'admin.permission:'.AdministratorPermission::EditCharacters->value,
                'throttle:admin-moderation',
            ])
            ->name('character-edit.update');
        Route::post('/moderation/accounts', [ModerationController::class, 'account'])
            ->middleware([
                'admin.permission:'.AdministratorPermission::ModerateAccounts->value,
                'throttle:admin-moderation',
            ])
            ->name('moderation.accounts');
        Route::post('/moderation/characters', [ModerationController::class, 'character'])
            ->middleware([
                'admin.permission:'.AdministratorPermission::ModerateCharacters->value,
                'throttle:admin-moderation',
            ])
            ->name('moderation.characters');
        Route::middleware('admin.permission:'.AdministratorPermission::ManageContent->value)
            ->group(function (): void {
                Route::get('/content/news', [AdminNewsPostController::class, 'index'])
                    ->name('news-posts.index');
                Route::post('/content/news', [AdminNewsPostController::class, 'store'])
                    ->name('news-posts.store');
                Route::put('/content/news/{newsPost}', [AdminNewsPostController::class, 'update'])
                    ->name('news-posts.update');
                Route::delete('/content/news/{newsPost}', [AdminNewsPostController::class, 'destroy'])
                    ->name('news-posts.destroy');
                Route::get('/content/polls', [AdminPollController::class, 'index'])
                    ->name('polls.index');
                Route::post('/content/polls', [AdminPollController::class, 'store'])
                    ->name('polls.store');
                Route::get('/content/polls/{poll}/edit', [AdminPollController::class, 'edit'])
                    ->name('polls.edit');
                Route::put('/content/polls/{poll}', [AdminPollController::class, 'update'])
                    ->name('polls.update');
                Route::post('/content/polls/{poll}/close', [AdminPollController::class, 'close'])
                    ->name('polls.close');
                Route::delete('/content/polls/{poll}', [AdminPollController::class, 'destroy'])
                    ->name('polls.destroy');
                Route::get('/content/polls/{poll}/results', [AdminPollController::class, 'results'])
                    ->name('polls.results');
                Route::get('/content/downloads', [AdminDownloadController::class, 'index'])
                    ->name('downloads.index');
                Route::post('/content/downloads', [AdminDownloadController::class, 'store'])
                    ->name('downloads.store');
                Route::put('/content/downloads/{download}', [AdminDownloadController::class, 'update'])
                    ->name('downloads.update');
                Route::delete('/content/downloads/{download}', [AdminDownloadController::class, 'destroy'])
                    ->name('downloads.destroy');
                Route::get('/content/hall-of-fame', [HallOfFameController::class, 'index'])
                    ->name('hall-of-fame.index');
                Route::get('/content/hall-of-fame/characters', [HallOfFameController::class, 'characters'])
                    ->middleware('throttle:admin-moderation')
                    ->name('hall-of-fame.characters');
                Route::post('/content/hall-of-fame', [HallOfFameController::class, 'store'])
                    ->name('hall-of-fame.store');
                Route::put('/content/hall-of-fame/{hallOfFamePeriod}', [HallOfFameController::class, 'update'])
                    ->name('hall-of-fame.update');
                Route::delete('/content/hall-of-fame/{hallOfFamePeriod}', [HallOfFameController::class, 'destroy'])
                    ->name('hall-of-fame.destroy');
                Route::get('/content/marketing', [MarketingCampaignController::class, 'index'])
                    ->name('marketing-campaigns.index');
                Route::post('/content/marketing', [MarketingCampaignController::class, 'store'])
                    ->name('marketing-campaigns.store');
                Route::get('/content/marketing/{marketingCampaign}', [MarketingCampaignController::class, 'edit'])
                    ->name('marketing-campaigns.edit');
                Route::put('/content/marketing/{marketingCampaign}', [MarketingCampaignController::class, 'update'])
                    ->name('marketing-campaigns.update');
                Route::delete('/content/marketing/{marketingCampaign}', [MarketingCampaignController::class, 'destroy'])
                    ->name('marketing-campaigns.destroy');
                Route::get('/content/marketing/{marketingCampaign}/preview', [MarketingCampaignController::class, 'preview'])
                    ->name('marketing-campaigns.preview');
                Route::post('/content/marketing/{marketingCampaign}/test', [MarketingCampaignController::class, 'sendTest'])
                    ->middleware('throttle:10,1')
                    ->name('marketing-campaigns.test');
                Route::post('/content/marketing/{marketingCampaign}/queue', [MarketingCampaignController::class, 'queue'])
                    ->middleware('throttle:10,1')
                    ->name('marketing-campaigns.queue');
                Route::post('/content/marketing/{marketingCampaign}/cancel', [MarketingCampaignController::class, 'cancel'])
                    ->name('marketing-campaigns.cancel');
                Route::post('/content/marketing/{marketingCampaign}/retry', [MarketingCampaignController::class, 'retry'])
                    ->middleware('throttle:10,1')
                    ->name('marketing-campaigns.retry');
            });
        Route::middleware('admin.full')->group(function (): void {
            Route::get('/game-masters', [GameMasterController::class, 'index'])
                ->name('game-masters.index');
            Route::post('/game-masters', [GameMasterController::class, 'store'])
                ->name('game-masters.store');
            Route::put('/game-masters/{gameMaster}', [GameMasterController::class, 'update'])
                ->name('game-masters.update');
        });
        Route::middleware('admin.permission:'.AdministratorPermission::ManageSettings->value)
            ->group(function (): void {
                Route::get('/character-rules/{profile}', [CharacterRuleProfileController::class, 'edit'])
                    ->name('character-rules.edit');
                Route::put('/character-rules/{profile}', [CharacterRuleProfileController::class, 'update'])
                    ->name('character-rules.update');
            });
        Route::get('/modules', [ModuleProfileController::class, 'index'])
            ->middleware('admin.permission:'.AdministratorPermission::ManageSettings->value)
            ->name('modules.index');
        Route::put('/modules', [ModuleProfileController::class, 'update'])
            ->middleware('admin.permission:'.AdministratorPermission::ManageSettings->value)
            ->name('modules.update');
        Route::get('/event-schedules', [EventScheduleController::class, 'index'])
            ->middleware('admin.permission:'.AdministratorPermission::ManageSettings->value)
            ->name('event-schedules.index');
        Route::post('/event-schedules', [EventScheduleController::class, 'store'])
            ->middleware('admin.permission:'.AdministratorPermission::ManageSettings->value)
            ->name('event-schedules.store');
        Route::put('/event-schedules/{eventScheduleEntry}', [EventScheduleController::class, 'update'])
            ->middleware('admin.permission:'.AdministratorPermission::ManageSettings->value)
            ->name('event-schedules.update');
        Route::middleware('admin.permission:'.AdministratorPermission::ManageSettings->value)
            ->group(function (): void {
                Route::get('/website-settings', [WebsiteSettingController::class, 'edit'])
                    ->name('website-settings.edit');
                Route::post('/social-links', [SocialLinkController::class, 'store'])
                    ->name('social-links.store');
                Route::put('/social-links/{socialLink}', [SocialLinkController::class, 'update'])
                    ->name('social-links.update');
                Route::delete('/social-links/{socialLink}', [SocialLinkController::class, 'destroy'])
                    ->name('social-links.destroy');
                Route::put('/website-settings', [WebsiteSettingController::class, 'update'])
                    ->name('website-settings.update');
                Route::get('/game-servers', [GameServerController::class, 'index'])
                    ->name('game-servers.index');
                Route::post('/game-servers', [GameServerController::class, 'store'])
                    ->name('game-servers.store');
                Route::put('/game-servers/{gameServer}', [GameServerController::class, 'update'])
                    ->name('game-servers.update');
                Route::delete('/game-servers/{gameServer}', [GameServerController::class, 'destroy'])
                    ->name('game-servers.destroy');
            });
        Route::get('/item-grants', [ItemGrantController::class, 'index'])
            ->middleware('admin.permission:'.AdministratorPermission::GrantItems->value)
            ->name('item-grants.index');
        Route::get('/item-grants/accounts', ItemGrantAccountController::class)
            ->middleware([
                'admin.permission:'.AdministratorPermission::GrantItems->value,
                'throttle:admin-item-grant-search',
            ])
            ->name('item-grants.accounts.index');
        Route::post('/item-grants', [ItemGrantController::class, 'store'])
            ->middleware([
                'admin.permission:'.AdministratorPermission::GrantItems->value,
                'throttle:admin-item-grant',
            ])
            ->name('item-grants.store');
        Route::post('/logout', [AdminAuthenticatedSessionController::class, 'destroy'])
            ->name('logout');
    });
});

Route::post('/locale/{locale}', LocaleController::class)
    ->whereIn('locale', array_keys(config('localization.supported', [])))
    ->name('locale.update');

Route::any('{fallbackPlaceholder}', static function (): never {
    abort(404);
})
    ->where('fallbackPlaceholder', '.*')
    ->fallback()
    ->withoutMiddleware(PreventRequestForgery::class);
