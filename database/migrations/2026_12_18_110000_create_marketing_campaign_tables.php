<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates marketing campaigns, their recipient snapshots and the unsubscribe list.
     */
    public function up(): void
    {
        Schema::create('marketing_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('subject', 200);
            $table->string('preheader', 255)->nullable();
            $table->text('body_markdown');
            $table->string('locale', 5);
            $table->string('status', 20)->index();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('recipients_total')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('suppressed_count')->default(0);
            $table->foreignId('created_by_administrator_id')
                ->nullable()
                ->constrained('administrators')
                ->noActionOnDelete();
            $table->foreignId('updated_by_administrator_id')
                ->nullable()
                ->constrained('administrators')
                ->noActionOnDelete();
            $table->foreignId('queued_by_administrator_id')
                ->nullable()
                ->constrained('administrators')
                ->noActionOnDelete();
            $table->timestamps();
        });

        Schema::create('marketing_campaign_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketing_campaign_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('account_id', 50);
            $table->string('email', 255);
            $table->string('status', 20);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('last_error', 1000)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['marketing_campaign_id', 'email']);
            $table->index(['marketing_campaign_id', 'status']);
        });

        Schema::create('marketing_email_suppressions', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 255)->unique();
            $table->timestamp('unsubscribed_at');
            $table->timestamps();
        });
    }

    /**
     * Removes the marketing tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('marketing_email_suppressions');
        Schema::dropIfExists('marketing_campaign_recipients');
        Schema::dropIfExists('marketing_campaigns');
    }
};
