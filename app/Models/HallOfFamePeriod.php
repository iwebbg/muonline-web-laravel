<?php

namespace App\Models;

use Database\Factories\HallOfFamePeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stores one dated Hall of Fame period whose ordered heroes are its entries.
 */
#[Fillable(['date_from', 'date_to'])]
final class HallOfFamePeriod extends Model
{
    /** @use HasFactory<HallOfFamePeriodFactory> */
    use HasFactory;

    /**
     * Casts the inclusive period boundaries to immutable dates.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_from' => 'immutable_date',
            'date_to' => 'immutable_date',
        ];
    }

    /**
     * Returns the heroes of this period ordered from first place downwards.
     *
     * @return HasMany<HallOfFameEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(HallOfFameEntry::class)->orderBy('position');
    }
}
