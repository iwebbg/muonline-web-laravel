<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the optional published page that holds the Terms of Sale.
     */
    public function up(): void
    {
        Schema::table('website_settings', function (Blueprint $table): void {
            $table->unsignedBigInteger('terms_of_sale_page_id')->nullable();
        });
    }

    /**
     * Removes the Terms of Sale page setting.
     */
    public function down(): void
    {
        Schema::table('website_settings', function (Blueprint $table): void {
            $table->dropColumn('terms_of_sale_page_id');
        });
    }
};
