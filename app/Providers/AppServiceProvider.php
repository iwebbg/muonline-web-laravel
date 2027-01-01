<?php

namespace App\Providers;

use App\Auth\GameAccountUserProvider;
use App\Game\Clocks\PostgresRealmClock;
use App\Game\Clocks\SqlServerRealmClock;
use App\Game\Clocks\SystemRealmClock;
use App\Game\Contracts\AccountEmailDirectory;
use App\Game\Contracts\CastleSiegeReadRepository;
use App\Game\Contracts\EventRankingRepository;
use App\Game\Contracts\GameAccountLookupRepository;
use App\Game\Contracts\GameServerStatus;
use App\Game\Contracts\GensMembershipRepository;
use App\Game\Contracts\LuckyCoinBalanceRepository;
use App\Game\Contracts\MapNameLookup;
use App\Game\Contracts\MasterProgressionRepository;
use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Contracts\RealmClock;
use App\Game\Contracts\RealmReadRepository;
use App\Game\Contracts\WeeklyContestRepository;
use App\Game\Repositories\EmptyAccountEmailDirectory;
use App\Game\Repositories\FixtureRealmReadRepository;
use App\Game\Repositories\LegacyGameAccountLookupRepository;
use App\Game\Repositories\SqlServerAccountEmailDirectory;
use App\Game\Repositories\UnavailableCastleSiegeReadRepository;
use App\Game\Repositories\UnavailableEventRankingRepository;
use App\Game\Repositories\UnavailableGensMembershipRepository;
use App\Game\Repositories\UnavailableLuckyCoinBalanceRepository;
use App\Game\Repositories\UnavailableMasterProgressionRepository;
use App\Game\Repositories\UnavailableNativeCreditsRepository;
use App\Game\Repositories\UnavailableWeeklyContestRepository;
use App\Game\Status\FixtureGameServerStatus;
use App\Game\Status\TcpGameServerStatus;
use App\Game\Versions\Contracts\GameDatabaseProfile;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\Version1_0M\DarksTeamMd5PasswordCodec;
use App\Game\Versions\Version97d99i\MapNameMapper;
use App\Installation\Contracts\ApplicationDatabaseInstaller;
use App\Installation\Contracts\ApplicationDatabaseUninstaller;
use App\Installation\Contracts\GameDatabaseInstaller;
use App\Installation\PostgresApplicationDatabaseInstaller;
use App\Installation\PostgresGameDatabaseInstaller;
use App\Installation\SqlServerApplicationDatabaseInstaller;
use App\Installation\SqlServerApplicationDatabaseUninstaller;
use App\Installation\SqlServerGameDatabaseInstaller;
use App\Modules\ModuleManager;
use App\Servers\CurrentGameServer;
use App\Themes\ThemeManager;
use App\Themes\ThemeViewPaths;
use App\Website\TermsOfSalePage;
use App\Website\VisitorAnalytics;
use App\Website\WebsiteSettings;
use App\Website\WebsiteSettingsManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as LaravelView;
use LogicException;
use Throwable;

/**
 * Registers version-aware game adapters, module settings and request limiters.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $profileKey = (string) config('game.profile.key');
        $profileClass = config('game.version_profiles.'.$profileKey);

        if (! is_string($profileClass) || ! is_subclass_of($profileClass, GameVersionProfile::class)) {
            throw new LogicException(sprintf(
                'Unsupported game version profile [%s].',
                $profileKey,
            ));
        }

        $this->app->singleton(GameVersionProfile::class, $profileClass);
        $this->app->singleton(GameDatabaseProfile::class, function (Application $application): GameDatabaseProfile {
            $profile = $application->make(GameVersionProfile::class);

            if (! $profile instanceof GameDatabaseProfile) {
                throw new LogicException('The selected game version does not define database provisioning rules.');
            }

            return $profile;
        });

        $versionProfile = $this->app->make(GameVersionProfile::class);

        $this->app->bind(MapNameLookup::class, MapNameMapper::class);

        $this->app->bind(
            CastleSiegeReadRepository::class,
            UnavailableCastleSiegeReadRepository::class,
        );
        $this->app->bind(
            MasterProgressionRepository::class,
            UnavailableMasterProgressionRepository::class,
        );
        $this->app->bind(
            GensMembershipRepository::class,
            UnavailableGensMembershipRepository::class,
        );
        $this->app->bind(
            LuckyCoinBalanceRepository::class,
            UnavailableLuckyCoinBalanceRepository::class,
        );

        $this->app->bind(
            NativeCreditsRepository::class,
            UnavailableNativeCreditsRepository::class,
        );
        $this->app->bind(
            EventRankingRepository::class,
            UnavailableEventRankingRepository::class,
        );
        $this->app->bind(
            WeeklyContestRepository::class,
            UnavailableWeeklyContestRepository::class,
        );

        foreach ($versionProfile->repositoryBindings() as $contract => $adapter) {
            $this->app->bind($contract, $adapter);
        }

        foreach ($versionProfile->itemServiceBindings() as $contract => $adapter) {
            $this->app->bind($contract, $adapter);
        }

        if (config('game.data_source') !== 'database') {
            $this->app->bind(RealmReadRepository::class, FixtureRealmReadRepository::class);
            $this->app->bind(
                CastleSiegeReadRepository::class,
                UnavailableCastleSiegeReadRepository::class,
            );
        }

        $gameDatabaseDriver = config('database.connections.game.driver');
        $databaseClockClass = $gameDatabaseDriver === 'pgsql'
            ? PostgresRealmClock::class
            : SqlServerRealmClock::class;
        $clockClass = config('game.data_source') === 'database'
            ? $databaseClockClass
            : SystemRealmClock::class;
        $serverStatusClass = config('game.data_source') === 'database'
            ? TcpGameServerStatus::class
            : FixtureGameServerStatus::class;

        $this->app->bind(RealmClock::class, $clockClass);
        $this->app->singleton(GameServerStatus::class, $serverStatusClass);
        $this->app->bind(GameAccountLookupRepository::class, LegacyGameAccountLookupRepository::class);
        $this->app->bind(
            AccountEmailDirectory::class,
            config('game.data_source') === 'database'
                ? SqlServerAccountEmailDirectory::class
                : EmptyAccountEmailDirectory::class,
        );
        $this->app->singleton(ModuleManager::class);
        $this->app->singleton(CurrentGameServer::class);
        $this->app->singleton(WebsiteSettingsManager::class);
        $this->app->singleton(
            ThemeManager::class,
            fn (): ThemeManager => new ThemeManager(
                themesPath: (string) config('themes.path'),
                defaultTheme: (string) config('themes.default'),
                labels: (array) config('themes.labels', []),
                parents: (array) config('themes.parents', []),
            ),
        );
        $this->app->bind(
            ApplicationDatabaseInstaller::class,
            fn (Application $application): ApplicationDatabaseInstaller => config('database.default') === 'pgsql'
                ? $application->make(PostgresApplicationDatabaseInstaller::class)
                : $application->make(SqlServerApplicationDatabaseInstaller::class),
        );
        $this->app->bind(ApplicationDatabaseUninstaller::class, SqlServerApplicationDatabaseUninstaller::class);
        $this->app->bind(
            GameDatabaseInstaller::class,
            fn (Application $application): GameDatabaseInstaller => config('database.connections.game.driver') === 'pgsql'
                ? $application->make(PostgresGameDatabaseInstaller::class)
                : $application->make(SqlServerGameDatabaseInstaller::class),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::anonymousComponentPath(resource_path('views/themes/muonline/components'));

        View::composer('*', function (LaravelView $view): void {
            // The version comes from the database, which an error page must not need.
            if (Str::startsWith($view->name(), ['errors.', 'errors::'])) {
                return;
            }

            $view->with(
                'currentGameServerVersion',
                $this->app->make(CurrentGameServer::class)->version(),
            );
        });

        View::composer(
            ['home', 'auth.login'],
            function (LaravelView $view): void {
                $gameServerStatus = $this->app->make(GameServerStatus::class);

                $view->with('gameServerOnline', $gameServerStatus->isOnline());
            },
        );
        View::composer(
            ['layouts.app', 'home'],
            function (LaravelView $view): void {
                $websiteSettings = $this->app->make(WebsiteSettingsManager::class)->current();

                $view->with('websiteSettings', $websiteSettings);

                if ($view->name() !== 'layouts.app') {
                    return;
                }

                $view->with('visitorAnalytics', VisitorAnalytics::fromConfiguration());
                $view->with('termsOfSaleUrl', $this->app->make(TermsOfSalePage::class)->url());
                $view->with(
                    'websiteLogoUrl',
                    $websiteSettings->logoPath === null
                        ? null
                        : Storage::disk('public')->url($websiteSettings->logoPath),
                );
                $view->with(
                    'websiteOgImageUrl',
                    $websiteSettings->ogImagePath === null
                        ? null
                        : Storage::disk('public')->url($websiteSettings->ogImagePath),
                );
            },
        );

        View::composer(['errors::*', 'errors.demo-mode'], function (): void {
            $this->applyErrorPageTheme();
        });

        View::composer('errors.layout', function (LaravelView $view): void {
            $websiteSettings = $this->errorPageWebsiteSettings();

            $view->with('websiteSettings', $websiteSettings);
            $view->with(
                'websiteLogoUrl',
                $websiteSettings->logoPath === null
                    ? null
                    : Storage::disk('public')->url($websiteSettings->logoPath),
            );
        });

        Auth::provider('game_accounts', function (Application $application): GameAccountUserProvider {
            return new GameAccountUserProvider(
                database: $application->make(DatabaseManager::class),
                versionProfile: $application->make(GameVersionProfile::class),
                darksTeamMd5PasswordCodec: $application->make(DarksTeamMd5PasswordCodec::class),
            );
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $username = Str::lower($request->string('username')->toString());
            $limiterKey = Str::transliterate($username.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('registration', function (Request $request): Limit {
            $limiterKey = Str::transliterate('registration|'.$request->ip());

            return Limit::perHour(10)->by($limiterKey);
        });

        RateLimiter::for('account-activation-link', function (Request $request): Limit {
            $accountId = Str::lower($request->string('account')->toString());
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perHour(5)->by($limiterKey);
        });

        RateLimiter::for('account-deletion', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perHour(5)->by($limiterKey);
        });

        RateLimiter::for('server-status', function (Request $request): Limit {
            return Limit::perMinute(60)->by('server-status|'.$request->ip());
        });

        RateLimiter::for('admin-login', function (Request $request): Limit {
            $email = Str::lower($request->string('email')->toString());
            $limiterKey = Str::transliterate($email.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('admin-wallet', function (Request $request): Limit {
            $administratorId = (string) ($request->user('admin')?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($administratorId.'|'.$request->ip());

            return Limit::perMinute(20)->by($limiterKey);
        });

        RateLimiter::for('vip-purchase', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('character-service', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('poll-vote', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');

            return Limit::perMinute(10)->by(Str::transliterate($accountId.'|'.$request->ip()));
        });

        RateLimiter::for('vote-claim', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('admin-vote-review', function (Request $request): Limit {
            $administratorId = (string) ($request->user('admin')?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($administratorId.'|'.$request->ip());

            return Limit::perMinute(30)->by($limiterKey);
        });

        RateLimiter::for('market-listing', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('market-purchase', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(10)->by($limiterKey);
        });

        RateLimiter::for('shop-purchase', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(10)->by($limiterKey);
        });

        RateLimiter::for('shop-reward', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(15)->by($limiterKey);
        });

        RateLimiter::for('credit-purchase', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');

            return Limit::perMinute(5)->by(Str::transliterate($accountId.'|'.$request->ip()));
        });

        RateLimiter::for('credit-earning', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');

            return Limit::perMinute(10)->by(Str::transliterate($accountId.'|'.$request->ip()));
        });

        RateLimiter::for('auction-bid', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(15)->by($limiterKey);
        });

        RateLimiter::for('web-storage', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(10)->by($limiterKey);
        });

        RateLimiter::for('jewel-bank', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(10)->by($limiterKey);
        });

        RateLimiter::for('zen-bank', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(10)->by($limiterKey);
        });

        RateLimiter::for('admin-market', function (Request $request): Limit {
            $administratorId = (string) ($request->user('admin')?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($administratorId.'|'.$request->ip());

            return Limit::perMinute(20)->by($limiterKey);
        });

        RateLimiter::for('admin-economy-recovery', function (Request $request): Limit {
            $administratorId = (string) ($request->user('admin')?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($administratorId.'|'.$request->ip());

            return Limit::perMinute(20)->by($limiterKey);
        });

        RateLimiter::for('admin-item-grant', function (Request $request): Limit {
            $administratorId = (string) ($request->user('admin')?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($administratorId.'|'.$request->ip());

            return Limit::perMinute(10)->by($limiterKey);
        });

        RateLimiter::for('admin-item-grant-search', function (Request $request): Limit {
            $administratorId = (string) ($request->user('admin')?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($administratorId.'|'.$request->ip());

            return Limit::perMinute(60)->by($limiterKey);
        });

        RateLimiter::for('reset-preview', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(30)->by($limiterKey);
        });

        RateLimiter::for('character-reset', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('grand-reset-preview', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(30)->by($limiterKey);
        });

        RateLimiter::for('grand-reset', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('stat-allocation-preview', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(30)->by($limiterKey);
        });

        RateLimiter::for('stat-allocation', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('stat-reset-preview', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(30)->by($limiterKey);
        });

        RateLimiter::for('stat-reset', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('pk-clear-preview', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(30)->by($limiterKey);
        });

        RateLimiter::for('pk-clear', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('move-to-town-preview', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(30)->by($limiterKey);
        });

        RateLimiter::for('move-to-town', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('item-storage', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(30)->by($limiterKey);
        });

        RateLimiter::for('account-credentials', function (Request $request): Limit {
            $accountId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });

        RateLimiter::for('admin-moderation', function (Request $request): Limit {
            $administratorId = (string) ($request->user('admin')?->getAuthIdentifier() ?? 'guest');
            $limiterKey = Str::transliterate($administratorId.'|'.$request->ip());

            return Limit::perMinute(20)->by($limiterKey);
        });

        RateLimiter::for('password-recovery-link', function (Request $request): Limit {
            $accountId = Str::lower($request->string('account')->toString());
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perHour(5)->by($limiterKey);
        });

        RateLimiter::for('password-recovery-reset', function (Request $request): Limit {
            $accountId = Str::lower($request->string('account')->toString());
            $limiterKey = Str::transliterate($accountId.'|'.$request->ip());

            return Limit::perMinute(5)->by($limiterKey);
        });
    }

    /**
     * Selects the theme of an error page, because a request can fail before the theme middleware runs.
     *
     * An error page must appear even without a database, so any failure leaves the core look.
     */
    private function applyErrorPageTheme(): void
    {
        $themeViewPaths = $this->app->make(ThemeViewPaths::class);

        try {
            $themeViewPaths->applyTo($this->app->make(Request::class));
        } catch (Throwable) {
            $themeViewPaths->restoreCore();
        }
    }

    /**
     * Resolves managed identity without allowing a database failure to break an error page.
     */
    private function errorPageWebsiteSettings(): WebsiteSettings
    {
        try {
            return $this->app->make(WebsiteSettingsManager::class)->current();
        } catch (Throwable) {
            return WebsiteSettings::defaults();
        }
    }
}
