<?php

namespace App\Models;

use App\GrandReset\GrandResetPointsMode;
use App\PkClear\PkClearPriceMode;
use App\Reset\InventoryPolicy;
use App\Reset\PointsMode;
use App\Reset\ResetRewardType;
use Database\Factories\ResetProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores the currently active application-owned reset policy draft.
 */
#[Fillable(['enabled', 'required_level', 'maximum_resets', 'maximum_stat', 'grand_reset_required_resets', 'base_zen_cost', 'multiply_cost_by_reset', 'clear_stats', 'points_mode', 'points_per_reset', 'inventory_policy', 'reset_reward_type', 'reset_reward_credits', 'reset_reward_shop_offer_id', 'grand_reset_enabled', 'grand_reset_required_level', 'maximum_grand_resets', 'grand_reset_base_zen_cost', 'grand_reset_multiply_cost', 'grand_reset_clear_stats', 'grand_reset_points_mode', 'grand_reset_points', 'grand_reset_inventory_policy', 'grand_reset_consume_required_resets', 'grand_reset_reward_type', 'grand_reset_reward_credits', 'grand_reset_reward_shop_offer_id', 'stat_reset_enabled', 'stat_reset_required_level', 'stat_reset_required_resets', 'stat_reset_zen_cost', 'pk_clear_enabled', 'pk_clear_required_level', 'pk_clear_base_zen_cost', 'pk_clear_price_mode', 'move_to_town_enabled', 'move_to_town_map', 'move_to_town_x', 'move_to_town_y', 'move_to_town_zen_cost', 'reset_points_per_grand_reset', 'vip_required_level', 'vip_base_zen_cost', 'grand_reset_vip_required_level', 'grand_reset_vip_base_zen_cost', 'stat_reset_points_from_resets', 'level_up_points_per_level', 'reset_level_tiers', 'revision', 'updated_by_administrator_id'])]
final class ResetProfile extends Model
{
    /** @use HasFactory<ResetProfileFactory> */
    use HasFactory;

    /**
     * Defines typed reset policy columns.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'required_level' => 'integer',
            'maximum_resets' => 'integer',
            'maximum_stat' => 'integer',
            'grand_reset_required_resets' => 'integer',
            'grand_reset_enabled' => 'boolean',
            'reset_reward_type' => ResetRewardType::class,
            'reset_reward_credits' => 'integer',
            'reset_reward_shop_offer_id' => 'integer',
            'grand_reset_required_level' => 'integer',
            'maximum_grand_resets' => 'integer',
            'grand_reset_base_zen_cost' => 'integer',
            'grand_reset_multiply_cost' => 'boolean',
            'grand_reset_clear_stats' => 'boolean',
            'grand_reset_points_mode' => GrandResetPointsMode::class,
            'grand_reset_points' => 'integer',
            'grand_reset_inventory_policy' => InventoryPolicy::class,
            'grand_reset_consume_required_resets' => 'boolean',
            'grand_reset_reward_type' => ResetRewardType::class,
            'grand_reset_reward_credits' => 'integer',
            'grand_reset_reward_shop_offer_id' => 'integer',
            'stat_reset_enabled' => 'boolean',
            'stat_reset_required_level' => 'integer',
            'stat_reset_required_resets' => 'integer',
            'stat_reset_zen_cost' => 'integer',
            'pk_clear_enabled' => 'boolean',
            'pk_clear_required_level' => 'integer',
            'pk_clear_base_zen_cost' => 'integer',
            'pk_clear_price_mode' => PkClearPriceMode::class,
            'move_to_town_enabled' => 'boolean',
            'move_to_town_map' => 'integer',
            'move_to_town_x' => 'integer',
            'move_to_town_y' => 'integer',
            'move_to_town_zen_cost' => 'integer',
            'reset_points_per_grand_reset' => 'integer',
            'vip_required_level' => 'integer',
            'vip_base_zen_cost' => 'integer',
            'grand_reset_vip_required_level' => 'integer',
            'grand_reset_vip_base_zen_cost' => 'integer',
            'stat_reset_points_from_resets' => 'boolean',
            'level_up_points_per_level' => 'integer',
            'reset_level_tiers' => 'array',
            'base_zen_cost' => 'integer',
            'multiply_cost_by_reset' => 'boolean',
            'clear_stats' => 'boolean',
            'points_mode' => PointsMode::class,
            'points_per_reset' => 'integer',
            'inventory_policy' => InventoryPolicy::class,
            'revision' => 'integer',
        ];
    }
}
