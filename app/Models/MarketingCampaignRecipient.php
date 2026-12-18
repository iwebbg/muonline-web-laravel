<?php

namespace App\Models;

use App\Marketing\MarketingRecipientStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracks the delivery of one campaign email to one game account address.
 *
 * @property MarketingRecipientStatus $status
 */
#[Fillable([
    'marketing_campaign_id',
    'account_id',
    'email',
    'status',
    'attempts',
    'last_error',
    'sent_at',
])]
final class MarketingCampaignRecipient extends Model
{
    /**
     * Returns the campaign this delivery belongs to.
     *
     * @return BelongsTo<MarketingCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'marketing_campaign_id');
    }

    /**
     * Casts the delivery state and counters to stable application types.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MarketingRecipientStatus::class,
            'attempts' => 'integer',
            'sent_at' => 'immutable_datetime',
        ];
    }
}
