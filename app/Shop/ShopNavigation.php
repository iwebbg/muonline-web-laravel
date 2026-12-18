<?php

namespace App\Shop;

use App\Modules\ModuleManager;
use App\Modules\ServerModule;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;

/**
 * Describes the shop entry of the account navigation from the enabled shop modules.
 */
final readonly class ShopNavigation
{
    /**
     * Maps each shop module to its page, in the order the shop menu shows them.
     *
     * @var array<string, string>
     */
    private const array MODULE_ROUTES = [
        ServerModule::WebShop->value => 'shop.items.index',
        ServerModule::MysteryBoxes->value => 'shop.mystery-boxes.index',
        ServerModule::ItemGenerator->value => 'account.item-generator.index',
        ServerModule::Rewards->value => 'account.rewards.index',
    ];

    /**
     * Creates the navigation with the active module states, URLs and translations.
     */
    public function __construct(
        private ModuleManager $moduleManager,
        private UrlGenerator $urlGenerator,
        private Translator $translator,
    ) {}

    /**
     * Returns the first enabled shop page, or null when the whole shop is disabled.
     */
    public function entryUrl(): ?string
    {
        foreach (self::MODULE_ROUTES as $module => $routeName) {
            if ($this->moduleManager->enabled(ServerModule::from($module))) {
                return $this->urlGenerator->route($routeName);
            }
        }

        return null;
    }

    /**
     * Lists the enabled shop sections, so the entry never promises a disabled one.
     */
    public function summary(): string
    {
        $sectionNames = [];

        foreach (array_keys(self::MODULE_ROUTES) as $module) {
            if ($this->moduleManager->enabled(ServerModule::from($module))) {
                $sectionNames[] = $this->translator->get('ui.account.navigation.shop_sections.'.$module);
            }
        }

        return implode(' · ', $sectionNames);
    }
}
