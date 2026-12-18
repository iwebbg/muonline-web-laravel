<?php

namespace App\Marketing\Actions;

use App\Marketing\Exceptions\MarketingCampaignRejected;
use App\Marketing\MarketingCampaignStatus;
use App\Marketing\MarketingRecipientStatus;
use App\Models\MarketingCampaign;
use Illuminate\Database\DatabaseManager;

/**
 * Stops a campaign that is waiting or sending; emails already sent stay sent.
 */
final readonly class CancelMarketingCampaign
{
    /**
     * Creates the action with the application database.
     */
    public function __construct(
        private DatabaseManager $database,
    ) {}

    /**
     * Marks the campaign and its unsent recipients as cancelled in one transaction.
     *
     * @throws MarketingCampaignRejected When the campaign is not being delivered.
     */
    public function execute(MarketingCampaign $campaign): void
    {
        $this->database->transaction(function () use ($campaign): void {
            $lockedCampaign = MarketingCampaign::query()
                ->lockForUpdate()
                ->findOrFail($campaign->getKey());

            if (! $lockedCampaign->status->isActive()) {
                throw new MarketingCampaignRejected('ui.admin.marketing_errors.not_active');
            }

            $lockedCampaign->recipients()
                ->whereIn('status', [MarketingRecipientStatus::Queued, MarketingRecipientStatus::Sending])
                ->update(['status' => MarketingRecipientStatus::Cancelled]);

            $sentCount = $lockedCampaign->recipients()
                ->where('status', MarketingRecipientStatus::Sent)
                ->count();

            $lockedCampaign->update([
                'status' => MarketingCampaignStatus::Cancelled,
                'sent_count' => $sentCount,
                'finished_at' => now(),
            ]);
        });
    }
}
