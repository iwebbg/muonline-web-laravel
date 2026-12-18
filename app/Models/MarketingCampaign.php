<?php

namespace App\Models;

use App\Marketing\MarketingCampaignStatus;
use Database\Factories\MarketingCampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stores one marketing email written by an administrator and its delivery progress.
 *
 * @property MarketingCampaignStatus $status
 */
#[Fillable([
    'subject',
    'preheader',
    'body_markdown',
    'locale',
    'status',
    'scheduled_at',
    'queued_at',
    'started_at',
    'finished_at',
    'recipients_total',
    'sent_count',
    'failed_count',
    'suppressed_count',
    'created_by_administrator_id',
    'updated_by_administrator_id',
    'queued_by_administrator_id',
])]
final class MarketingCampaign extends Model
{
    /** @use HasFactory<MarketingCampaignFactory> */
    use HasFactory;

    /**
     * Returns the addresses selected when the campaign was queued.
     *
     * @return HasMany<MarketingCampaignRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(MarketingCampaignRecipient::class);
    }

    /**
     * Returns how many recipients are already handled, as a whole percentage.
     */
    public function progressPercent(): int
    {
        if ($this->recipients_total === 0) {
            return 0;
        }

        $processedCount = $this->sent_count + $this->failed_count + $this->suppressed_count;

        return (int) floor($processedCount * 100 / $this->recipients_total);
    }

    /**
     * Casts the status, timestamps and counters to stable application types.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MarketingCampaignStatus::class,
            'scheduled_at' => 'immutable_datetime',
            'queued_at' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'recipients_total' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
            'suppressed_count' => 'integer',
        ];
    }
}
