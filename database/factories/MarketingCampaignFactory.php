<?php

namespace Database\Factories;

use App\Marketing\MarketingCampaignStatus;
use App\Models\MarketingCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketingCampaign>
 */
final class MarketingCampaignFactory extends Factory
{
    /**
     * Defines a draft campaign with a short Markdown message.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject' => 'The server is open',
            'preheader' => 'Log in tonight',
            'body_markdown' => "## The gates are open\n\nCome and **play** with us.",
            'locale' => 'en',
            'status' => MarketingCampaignStatus::Draft,
        ];
    }
}
