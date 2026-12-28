<?php

namespace App\Website;

use App\Content\NewsPostStatus;
use App\Content\NewsPostType;
use App\Models\NewsPost;
use Illuminate\Database\Eloquent\Builder;

/**
 * Resolves the published page that the website settings name as the Terms of Sale.
 */
final readonly class TermsOfSalePage
{
    /**
     * Creates the resolver with the current website settings.
     */
    public function __construct(
        private WebsiteSettingsManager $websiteSettingsManager,
    ) {}

    /**
     * Returns the selected page while it is a published page, otherwise null.
     */
    public function current(): ?NewsPost
    {
        $pageId = $this->websiteSettingsManager->current()->termsOfSalePageId;

        if ($pageId === null) {
            return null;
        }

        return self::publishedPages()->whereKey($pageId)->first();
    }

    /**
     * Returns the public address of the selected page, or null when none is published.
     */
    public function url(): ?string
    {
        $page = $this->current();

        if (! $page instanceof NewsPost) {
            return null;
        }

        return route('pages.show', $page->slug);
    }

    /**
     * Builds the query for pages that are published and visible now.
     *
     * @return Builder<NewsPost>
     */
    public static function publishedPages(): Builder
    {
        return NewsPost::query()
            ->where('type', NewsPostType::Page)
            ->where('status', NewsPostStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
