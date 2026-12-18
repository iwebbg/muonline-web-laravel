<?php

namespace App\Marketing\Actions;

use App\Game\Contracts\AccountEmailDirectory;
use App\Marketing\Exceptions\MarketingCampaignRejected;
use App\Marketing\MarketingAudienceMember;
use App\Marketing\MarketingCampaignStatus;
use App\Marketing\MarketingRecipientStatus;
use App\Marketing\SendMarketingCampaignBatch;
use App\Models\Administrator;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignRecipient;
use App\Models\MarketingEmailSuppression;
use Carbon\CarbonImmutable;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;

/**
 * Freezes the recipient list of a campaign and hands its delivery to the queue.
 */
final readonly class QueueMarketingCampaign
{
    private const int AUDIENCE_CHUNK_SIZE = 500;

    /**
     * Creates the action with the account directory and the application database.
     */
    public function __construct(
        private AccountEmailDirectory $accountEmailDirectory,
        private DatabaseManager $database,
    ) {}

    /**
     * Selects every active account address once, then queues the first batch.
     *
     * Addresses that unsubscribed or are not valid email addresses are left out.
     * After a cancellation, addresses that already received the campaign are kept
     * as sent and are not emailed again.
     * Writes the recipients and the campaign state in one transaction.
     *
     * @return int The number of addresses that will now receive the campaign.
     *
     * @throws MarketingCampaignRejected When the campaign was already queued or
     *                                   nobody can receive it.
     */
    public function execute(
        MarketingCampaign $campaign,
        ?CarbonImmutable $scheduledAt,
        Administrator $administrator,
    ): int {
        $recipientCount = $this->database->transaction(function () use (
            $campaign,
            $scheduledAt,
            $administrator,
        ): int {
            $lockedCampaign = MarketingCampaign::query()
                ->lockForUpdate()
                ->findOrFail($campaign->getKey());

            if (! $lockedCampaign->status->isEditable()) {
                throw new MarketingCampaignRejected('ui.admin.marketing_errors.already_queued');
            }

            $lockedCampaign->recipients()
                ->where('status', '<>', MarketingRecipientStatus::Sent)
                ->delete();
            $alreadySentEmails = $lockedCampaign->recipients()->pluck('email')->all();
            $recipientCount = $this->storeRecipients($lockedCampaign, $alreadySentEmails);

            if ($recipientCount === 0) {
                throw new MarketingCampaignRejected('ui.admin.marketing_errors.empty_audience');
            }

            $isScheduled = $scheduledAt !== null && $scheduledAt->isFuture();
            $status = $isScheduled
                ? MarketingCampaignStatus::Scheduled
                : MarketingCampaignStatus::Queued;

            $lockedCampaign->update([
                'status' => $status,
                'scheduled_at' => $isScheduled ? $scheduledAt : null,
                'queued_at' => now(),
                'started_at' => null,
                'finished_at' => null,
                'recipients_total' => count($alreadySentEmails) + $recipientCount,
                'sent_count' => count($alreadySentEmails),
                'failed_count' => 0,
                'suppressed_count' => 0,
                'queued_by_administrator_id' => $administrator->getKey(),
            ]);

            return $recipientCount;
        });

        $campaign->refresh();
        $pendingJob = SendMarketingCampaignBatch::dispatch($campaign->getKey());

        if ($campaign->scheduled_at !== null) {
            $pendingJob->delay($campaign->scheduled_at);
        }

        return $recipientCount;
    }

    /**
     * Inserts one queued row per distinct, valid and subscribed address.
     *
     * @param  list<string>  $alreadySentEmails  Addresses that received the campaign
     *                                           before it was cancelled.
     */
    private function storeRecipients(MarketingCampaign $campaign, array $alreadySentEmails): int
    {
        $suppressedEmails = array_flip(
            MarketingEmailSuppression::query()->pluck('email')->all(),
        );
        $seenEmails = array_fill_keys($alreadySentEmails, true);
        $recipientCount = 0;

        $this->accountEmailDirectory->eachActiveAccount(
            self::AUDIENCE_CHUNK_SIZE,
            function (array $members) use ($campaign, $suppressedEmails, &$seenEmails, &$recipientCount): void {
                $rows = [];
                $createdAt = now();

                foreach ($members as $member) {
                    $email = $this->deliverableEmail($member);

                    if ($email === null || isset($seenEmails[$email]) || isset($suppressedEmails[$email])) {
                        continue;
                    }

                    $seenEmails[$email] = true;
                    $rows[] = [
                        'marketing_campaign_id' => $campaign->getKey(),
                        'account_id' => $member->accountId,
                        'email' => $email,
                        'status' => MarketingRecipientStatus::Queued->value,
                        'attempts' => 0,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ];
                }

                foreach (array_chunk($rows, 100) as $rowChunk) {
                    MarketingCampaignRecipient::query()->insert($rowChunk);
                }

                $recipientCount += count($rows);
            },
        );

        return $recipientCount;
    }

    /**
     * Returns the lower-case address when it is a valid email address.
     */
    private function deliverableEmail(MarketingAudienceMember $member): ?string
    {
        $email = Str::lower(trim($member->email));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        return $email;
    }
}
