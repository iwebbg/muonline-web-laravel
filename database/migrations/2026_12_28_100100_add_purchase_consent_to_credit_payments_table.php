<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the buyer's immediate-delivery consent and the confirmation e-mail marker.
     */
    public function up(): void
    {
        Schema::table('credit_payments', function (Blueprint $table): void {
            $table->timestamp('consented_at')->nullable();
            $table->char('consent_text_hash', 64)->nullable();
            $table->string('consent_locale', 5)->nullable();
            $table->string('consent_ip', 45)->nullable();
            $table->unsignedBigInteger('consent_terms_page_id')->nullable();
            $table->timestamp('confirmation_email_sent_at')->nullable();
        });
    }

    /**
     * Removes the consent and confirmation e-mail columns.
     */
    public function down(): void
    {
        Schema::table('credit_payments', function (Blueprint $table): void {
            $table->dropColumn([
                'consented_at',
                'consent_text_hash',
                'consent_locale',
                'consent_ip',
                'consent_terms_page_id',
                'confirmation_email_sent_at',
            ]);
        });
    }
};
