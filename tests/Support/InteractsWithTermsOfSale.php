<?php

namespace Tests\Support;

use App\Models\NewsPost;
use App\Models\WebsiteSetting;

/**
 * Publishes a Terms of Sale page and selects it in the website settings for credit purchase tests.
 */
trait InteractsWithTermsOfSale
{
    /**
     * Creates a published Terms of Sale page and points the website settings at it.
     */
    protected function publishTermsOfSale(): NewsPost
    {
        $page = NewsPost::factory()->page()->published()->create([
            'slug' => 'terms-of-sale',
            'title_en' => 'Terms of Sale',
            'title_bg' => 'Условия за продажба',
        ]);
        $setting = WebsiteSetting::query()->first() ?? new WebsiteSetting;

        $setting->forceFill(['terms_of_sale_page_id' => $page->getKey()])->save();

        return $page;
    }
}
