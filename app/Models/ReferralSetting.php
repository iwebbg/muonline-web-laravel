<?php

namespace App\Models;

use Database\Factories\ReferralSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores the active administrator policy for the welcome bonus and friend invites.
 */
#[Fillable(['settings', 'revision', 'updated_by_administrator_id'])]
final class ReferralSetting extends Model
{
    /** @use HasFactory<ReferralSettingFactory> */
    use HasFactory;

    /**
     * Casts the policy document and its revision to exact application types.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'revision' => 'integer',
            'updated_by_administrator_id' => 'integer',
        ];
    }
}
