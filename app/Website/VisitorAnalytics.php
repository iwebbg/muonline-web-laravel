<?php

namespace App\Website;

/**
 * Describes the optional visitor analytics script and the pages it may measure.
 */
final readonly class VisitorAnalytics
{
    /**
     * Lists the routes whose address holds a private token. The script reports
     * full page addresses, so it must never load on these pages.
     *
     * @var list<string>
     */
    private const array PRIVATE_ADDRESS_ROUTES = [
        'password.reset',
        'account.activation',
        'marketing.unsubscribe',
        'marketing.unsubscribe.store',
        'account.credit-payments.return',
    ];

    /**
     * Creates the analytics description from the configured script and website key.
     */
    public function __construct(
        public string $scriptUrl,
        public string $websiteKey,
    ) {}

    /**
     * Builds the description from the application configuration.
     */
    public static function fromConfiguration(): self
    {
        return new self(
            scriptUrl: trim((string) config('services.visitor_analytics.script_url')),
            websiteKey: trim((string) config('services.visitor_analytics.website_key')),
        );
    }

    /**
     * Tells whether both environment values are present and the script uses HTTPS.
     */
    public function isConfigured(): bool
    {
        if ($this->websiteKey === '') {
            return false;
        }

        $hasValidUrl = filter_var($this->scriptUrl, FILTER_VALIDATE_URL) !== false;

        return $hasValidUrl && str_starts_with(strtolower($this->scriptUrl), 'https://');
    }

    /**
     * Tells whether the page behind a route name may be reported to the analytics service.
     */
    public function measuresRoute(?string $routeName): bool
    {
        return ! in_array($routeName, self::PRIVATE_ADDRESS_ROUTES, true);
    }
}
