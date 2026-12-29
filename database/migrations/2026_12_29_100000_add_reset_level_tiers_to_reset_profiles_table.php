<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the optional reset level tiers chosen by the character's current reset count.
     *
     * Null keeps the single required_level and vip_required_level, as before.
     */
    public function up(): void
    {
        Schema::table('reset_profiles', function (Blueprint $table): void {
            $table->json('reset_level_tiers')->nullable();
        });
    }

    /**
     * Removes the reset level tiers.
     */
    public function down(): void
    {
        Schema::table('reset_profiles', function (Blueprint $table): void {
            $table->dropColumn('reset_level_tiers');
        });
    }
};
