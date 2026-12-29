<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Records when the buyer cancelled an unpaid credits order.
     */
    public function up(): void
    {
        Schema::table('credit_payments', function (Blueprint $table): void {
            $table->timestamp('cancelled_at')->nullable();
        });
    }

    /**
     * Removes the cancellation time.
     */
    public function down(): void
    {
        Schema::table('credit_payments', function (Blueprint $table): void {
            $table->dropColumn('cancelled_at');
        });
    }
};
