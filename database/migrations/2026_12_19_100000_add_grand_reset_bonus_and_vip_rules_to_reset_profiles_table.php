<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the lasting grand-reset bonus and the VIP levels and prices.
     *
     * The defaults keep every saved profile working as before: no bonus and no separate VIP value.
     */
    public function up(): void
    {
        Schema::table('reset_profiles', function (Blueprint $table): void {
            $table->unsignedInteger('reset_points_per_grand_reset')->default(0)->after('points_per_reset');
            $table->unsignedSmallInteger('vip_required_level')->nullable()->after('required_level');
            $table->unsignedBigInteger('vip_base_zen_cost')->nullable()->after('base_zen_cost');
            $table->unsignedSmallInteger('grand_reset_vip_required_level')->nullable()->after('grand_reset_required_level');
            $table->unsignedBigInteger('grand_reset_vip_base_zen_cost')->nullable()->after('grand_reset_base_zen_cost');
        });
    }

    /**
     * Removes the bonus and VIP values.
     */
    public function down(): void
    {
        Schema::table('reset_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'reset_points_per_grand_reset',
                'vip_required_level',
                'vip_base_zen_cost',
                'grand_reset_vip_required_level',
                'grand_reset_vip_base_zen_cost',
            ]);
        });
    }
};
