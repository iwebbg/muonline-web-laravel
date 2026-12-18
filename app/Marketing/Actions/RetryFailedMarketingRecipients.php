<?php

namespace App\Marketing\Actions;

use App\Marketing\Exceptions\MarketingCampaignRejected;
use App\Marketing\MarketingCampaignStatus;
use App\Marketing\MarketingRecipientStatus;
use App\Marketing\SendMarketingCampaignBatch;
use App\Models\MarketingCampaign;
use Illuminate\Database\DatabaseManager;

/**
 * Sends a finished campaign again, but only to the addresses that failed.
 */
final readonly class RetryFailedMarketingRecipients
{
    /**
     * Creates the action with the application database.
     */
    public function __construct(
        private DatabaseManager $database,
    ) {}

    /**
     * Requeues failed recipients with fresh attempts and starts a new batch.
     *
     * @return int The number of addresses that will be tried again.
     *
     * @throws MarketingCampaignRejected When the campaign has no failed addresses.
     */
    public function execute(MarketingCampaign $campaign): int
    {
        $retryCount = $this->database->transaction(function () use ($campaign): int {
            $lockedCampaign = MarketingCampaign::query()
                ->lockForUpdate()
                ->findOrFail($campaign->getKey());

            if ($lockedCampaign->status !== MarketingCampaignStatus::Partial) {
                throw new MarketingCampaignRejected('ui.admin.marketing_errors.nothing_to_retry');
            }

            $retryCount = $lockedCampaign->recipients()
                ->where('status', MarketingRecipientStatus::Failed)
                ->update([
                    'status' => MarketingRecipientStatus::Queued,
                    'attempts' => 0,
                    'last_error' => null,
                ]);

            $lockedCampaign->update([
                'status' => MarketingCampaignStatus::Queued,
                'failed_count' => 0,
                'finished_at' => null,
            ]);

            return $retryCount;
        });

        SendMarketingCampaignBatch::dispatch($campaign->getKey());

        return $retryCount;
    }
}
