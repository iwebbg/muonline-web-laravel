<?php

namespace App\Models;

use App\Polls\PollRequirementType;
use App\Polls\PollState;
use Carbon\CarbonImmutable;
use Database\Factories\PollFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stores one bilingual account poll with its voting window and character requirement.
 */
#[Fillable([
    'question_en',
    'question_bg',
    'starts_at',
    'ends_at',
    'closed_at',
    'requirement_type',
    'requirement_value',
    'created_by_administrator_id',
    'updated_by_administrator_id',
])]
final class Poll extends Model
{
    /** @use HasFactory<PollFactory> */
    use HasFactory;

    /**
     * Returns the answers in their display order.
     *
     * @return HasMany<PollOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('position');
    }

    /**
     * Returns every vote cast in this poll.
     *
     * @return HasMany<PollVote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    /**
     * Limits a query to polls that accept votes at the given moment.
     *
     * @param  Builder<Poll>  $query
     * @return Builder<Poll>
     */
    public function scopeActiveAt(Builder $query, CarbonImmutable $moment): Builder
    {
        return $query
            ->whereNull('closed_at')
            ->where('starts_at', '<=', $moment)
            ->where('ends_at', '>', $moment);
    }

    /**
     * Returns whether the poll has not started, is open or is closed at the given moment.
     *
     * A poll is closed once an administrator closes it or its end time passes.
     */
    public function stateAt(CarbonImmutable $moment): PollState
    {
        if ($this->closed_at !== null || $this->ends_at->lessThanOrEqualTo($moment)) {
            return PollState::Closed;
        }

        if ($this->starts_at->greaterThan($moment)) {
            return PollState::Scheduled;
        }

        return PollState::Active;
    }

    /**
     * Returns the question in the locale, falling back to English.
     */
    public function localizedQuestion(string $locale): string
    {
        if ($locale === 'bg' && is_string($this->question_bg) && $this->question_bg !== '') {
            return $this->question_bg;
        }

        return $this->question_en;
    }

    /**
     * Casts times, the requirement and its minimum to typed values.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
            'requirement_type' => PollRequirementType::class,
            'requirement_value' => 'integer',
            'created_by_administrator_id' => 'integer',
            'updated_by_administrator_id' => 'integer',
        ];
    }
}
