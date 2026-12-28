<?php

namespace App\Models;

use Database\Factories\PollOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores one bilingual answer of a poll.
 */
#[Fillable([
    'poll_id',
    'position',
    'label_en',
    'label_bg',
])]
final class PollOption extends Model
{
    /** @use HasFactory<PollOptionFactory> */
    use HasFactory;

    /**
     * Returns the poll this answer belongs to.
     *
     * @return BelongsTo<Poll, $this>
     */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    /**
     * Returns the label in the locale, falling back to English.
     */
    public function localizedLabel(string $locale): string
    {
        if ($locale === 'bg' && is_string($this->label_bg) && $this->label_bg !== '') {
            return $this->label_bg;
        }

        return $this->label_en;
    }

    /**
     * Casts the display position to an integer.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }
}
