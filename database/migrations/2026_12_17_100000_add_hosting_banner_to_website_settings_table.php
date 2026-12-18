<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the switch for the hosting banner on the home page, on by default.
     */
    public function up(): void
    {
        Schema::table('website_settings', function (Blueprint $table): void {
            $table->boolean('hosting_banner_enabled')->default(true);
        });
    }

    /**
     * Removes the hosting banner switch from website settings.
     */
    public function down(): void
    {
        Schema::table('website_settings', function (Blueprint $table): void {
            $table->dropColumn('hosting_banner_enabled');
        });
    }
};
