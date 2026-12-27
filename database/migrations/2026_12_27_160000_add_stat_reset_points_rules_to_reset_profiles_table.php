<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the stat reset choice between refunding spent points and recalculating them from resets.
     */
    public function up(): void
    {
        Schema::table('reset_profiles', function (Blueprint $table) {
            $table->boolean('stat_reset_points_from_resets')
                ->default(false)
                ->after('stat_reset_zen_cost');
            $table->unsignedSmallInteger('level_up_points_per_level')
                ->default(5)
                ->after('stat_reset_points_from_resets');
        });
    }

    /**
     * Removes the stat reset points rules.
     */
    public function down(): void
    {
        Schema::table('reset_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'stat_reset_points_from_resets',
                'level_up_points_per_level',
            ]);
        });
    }
};
