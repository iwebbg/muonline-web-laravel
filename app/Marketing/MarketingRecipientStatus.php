<?php

namespace App\Marketing;

/**
 * Describes the delivery state of one campaign email to one address.
 */
enum MarketingRecipientStatus: string
{
    case Queued = 'queued';
    case Sending = 'sending';
    case Sent = 'sent';
    case Failed = 'failed';
    case Suppressed = 'suppressed';
    case Cancelled = 'cancelled';
}
