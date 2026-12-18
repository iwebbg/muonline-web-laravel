<?php

namespace App\Marketing;

use App\Mail\MailBranding;
use App\Mail\MarketingCampaignMail;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignRecipient;
use App\Website\WebsiteSettingsManager;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * Builds the email a campaign sends, for real recipients and for administrator tests.
 */
final readonly class MarketingCampaignMessages
{
    /**
     * Creates the builder with the website identity, URLs and Markdown renderer.
     */
    public function __construct(
        private WebsiteSettingsManager $websiteSettingsManager,
        private UrlGenerator $urlGenerator,
        private MarketingMessageRenderer $renderer,
    ) {}

    /**
     * Builds the message for one recipient with a personal unsubscribe link.
     */
    public function forRecipient(
        MarketingCampaign $campaign,
        MarketingCampaignRecipient $recipient,
    ): MarketingCampaignMail {
        $unsubscribeUrl = $this->urlGenerator->signedRoute(
            'marketing.unsubscribe',
            ['marketingCampaignRecipient' => $recipient->getKey()],
        );

        return $this->message($campaign, $unsubscribeUrl);
    }

    /**
     * Builds the message an administrator sends to check the campaign before release.
     */
    public function forTest(MarketingCampaign $campaign): MarketingCampaignMail
    {
        return $this->message($campaign, null);
    }

    /**
     * Combines the rendered campaign body with the current website branding.
     */
    private function message(MarketingCampaign $campaign, ?string $unsubscribeUrl): MarketingCampaignMail
    {
        $mailBranding = MailBranding::fromWebsiteSettings($this->websiteSettingsManager->current());

        return new MarketingCampaignMail(
            campaignSubject: $campaign->subject,
            preheader: $campaign->preheader,
            bodyHtml: $this->renderer->toHtml($campaign->body_markdown),
            unsubscribeUrl: $unsubscribeUrl,
            mailBranding: $mailBranding,
        );
    }
}
