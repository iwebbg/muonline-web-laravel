<?php

namespace App\Marketing;

/**
 * Describes where one marketing campaign is in its life from draft to delivery.
 */
enum MarketingCampaignStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Queued = 'queued';
    case Sending = 'sending';
    case Sent = 'sent';
    case Partial = 'partial';
    case Cancelled = 'cancelled';

    /**
     * Reports whether the campaign text may still change.
     */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Cancelled;
    }

    /**
     * Reports whether background jobs are still delivering the campaign.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Scheduled, self::Queued, self::Sending], true);
    }
}
