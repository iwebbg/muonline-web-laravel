<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores one hero at one position of a Hall of Fame period.
 */
#[Fillable(['hall_of_fame_period_id', 'position', 'character_name'])]
final class HallOfFameEntry extends Model
{
    /**
     * Casts the one-based placement.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hall_of_fame_period_id' => 'integer',
            'position' => 'integer',
        ];
    }

    /**
     * Returns the period this placement belongs to.
     *
     * @return BelongsTo<HallOfFamePeriod, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(HallOfFamePeriod::class, 'hall_of_fame_period_id');
    }
}
