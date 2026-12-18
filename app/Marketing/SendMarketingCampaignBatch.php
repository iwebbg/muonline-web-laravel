<?php

namespace App\Marketing;

use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignRecipient;
use App\Models\MarketingEmailSuppression;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends the next batch of one campaign in the background and queues the batch after it.
 *
 * Each recipient row is the source of truth, so a restarted or repeated job never
 * emails an address twice. On the synchronous queue, used by tests, all batches run
 * one after another in the same job instead.
 */
final class SendMarketingCampaignBatch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    /**
     * Creates the job for one campaign identifier.
     */
    public function __construct(
        public readonly int $campaignId,
    ) {}

    /**
     * Keeps two batches of the same campaign from running at once.
     *
     * @return list<object>
     */
    public function middleware(): array
    {
        $lock = new WithoutOverlapping('marketing-campaign-'.$this->campaignId);

        return [$lock->releaseAfter(10)->expireAfter(180)];
    }

    /**
     * Sends up to one batch of queued recipients, then records the progress.
     */
    public function handle(MarketingCampaignMessages $messages): void
    {
        $campaign = MarketingCampaign::query()->find($this->campaignId);

        if (! $campaign instanceof MarketingCampaign || ! $campaign->status->isActive()) {
            return;
        }

        if ($campaign->scheduled_at !== null && $campaign->scheduled_at->isFuture()) {
            if (! $this->runsSynchronously()) {
                self::dispatch($campaign->getKey())->delay($campaign->scheduled_at);
            }

            return;
        }

        $campaign->update([
            'status' => MarketingCampaignStatus::Sending,
            'started_at' => $campaign->started_at ?? now(),
        ]);

        do {
            $hasMoreRecipients = $this->sendBatch($campaign, $messages);
        } while ($hasMoreRecipients && $this->runsSynchronously());

        if ($hasMoreRecipients) {
            $delaySeconds = max(0, (int) config('marketing.batch_delay_seconds'));
            self::dispatch($campaign->getKey())->delay(now()->addSeconds($delaySeconds));
        }
    }

    /**
     * Returns recipients that were interrupted in the middle of sending to the queue.
     */
    public function failed(?Throwable $exception): void
    {
        MarketingCampaignRecipient::query()
            ->where('marketing_campaign_id', $this->campaignId)
            ->where('status', MarketingRecipientStatus::Sending)
            ->update(['status' => MarketingRecipientStatus::Queued]);
    }

    /**
     * Sends one batch and reports whether recipients are still waiting.
     */
    private function sendBatch(MarketingCampaign $campaign, MarketingCampaignMessages $messages): bool
    {
        $batchSize = max(1, (int) config('marketing.batch_size'));
        $recipients = $campaign->recipients()
            ->where('status', MarketingRecipientStatus::Queued)
            ->orderBy('id')
            ->limit($batchSize)
            ->get();

        foreach ($recipients as $recipient) {
            if ($campaign->fresh()?->status === MarketingCampaignStatus::Cancelled) {
                return false;
            }

            $this->deliver($campaign, $recipient, $messages);
        }

        return $this->recordProgress($campaign);
    }

    /**
     * Reports whether the job runs inside the current request instead of a worker.
     */
    private function runsSynchronously(): bool
    {
        return $this->job === null || $this->job->getConnectionName() === 'sync';
    }

    /**
     * Sends one email unless the address unsubscribed after the campaign was queued.
     */
    private function deliver(
        MarketingCampaign $campaign,
        MarketingCampaignRecipient $recipient,
        MarketingCampaignMessages $messages,
    ): void {
        $isSuppressed = MarketingEmailSuppression::query()
            ->where('email', Str::lower($recipient->email))
            ->exists();

        if ($isSuppressed) {
            $recipient->update(['status' => MarketingRecipientStatus::Suppressed]);

            return;
        }

        $recipient->update([
            'status' => MarketingRecipientStatus::Sending,
            'attempts' => $recipient->attempts + 1,
            'last_error' => null,
        ]);

        try {
            Mail::to($recipient->email)
                ->locale($campaign->locale)
                ->send($messages->forRecipient($campaign, $recipient));
        } catch (Throwable $exception) {
            report($exception);
            $hasAttemptsLeft = $recipient->attempts < (int) config('marketing.max_attempts');
            $nextStatus = $hasAttemptsLeft
                ? MarketingRecipientStatus::Queued
                : MarketingRecipientStatus::Failed;

            $recipient->update([
                'status' => $nextStatus,
                'last_error' => Str::limit($exception->getMessage(), 990),
            ]);

            return;
        }

        $recipient->update([
            'status' => MarketingRecipientStatus::Sent,
            'sent_at' => now(),
        ]);
    }

    /**
     * Updates the counters, finishes the campaign when nobody waits and reports whether
     * recipients are still waiting.
     */
    private function recordProgress(MarketingCampaign $campaign): bool
    {
        $campaign->refresh();

        if ($campaign->status === MarketingCampaignStatus::Cancelled) {
            return false;
        }

        $sentCount = $this->countRecipients($campaign, [MarketingRecipientStatus::Sent]);
        $failedCount = $this->countRecipients($campaign, [MarketingRecipientStatus::Failed]);
        $suppressedCount = $this->countRecipients($campaign, [MarketingRecipientStatus::Suppressed]);
        $remainingCount = $this->countRecipients($campaign, [
            MarketingRecipientStatus::Queued,
            MarketingRecipientStatus::Sending,
        ]);

        $attributes = [
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'suppressed_count' => $suppressedCount,
        ];

        if ($remainingCount > 0) {
            $campaign->update($attributes);

            return true;
        }

        $finalStatus = $failedCount > 0
            ? MarketingCampaignStatus::Partial
            : MarketingCampaignStatus::Sent;

        $campaign->update([
            ...$attributes,
            'status' => $finalStatus,
            'finished_at' => now(),
        ]);

        return false;
    }

    /**
     * Counts the campaign recipients that are in one of the given states.
     *
     * @param  list<MarketingRecipientStatus>  $statuses
     */
    private function countRecipients(MarketingCampaign $campaign, array $statuses): int
    {
        return $campaign->recipients()
            ->whereIn('status', $statuses)
            ->count();
    }
}
