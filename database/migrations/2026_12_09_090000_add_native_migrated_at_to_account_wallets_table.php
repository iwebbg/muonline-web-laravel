<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marks wallets whose balance already lives in the game's MEMB_CREDITS table.
     */
    public function up(): void
    {
        Schema::table('account_wallets', function (Blueprint $table): void {
            $table->timestamp('native_migrated_at')->nullable()->after('balance');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('account_wallets', function (Blueprint $table): void {
            $table->dropColumn('native_migrated_at');
        });
    }
};
