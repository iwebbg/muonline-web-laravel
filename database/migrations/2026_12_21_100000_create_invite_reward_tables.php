<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the application-owned tables for the welcome bonus and friend invites.
     */
    public function up(): void
    {
        Schema::create('referral_settings', function (Blueprint $table): void {
            $table->id();
            $table->json('settings');
            $table->unsignedInteger('revision')->default(1);
            $table->foreignId('updated_by_administrator_id')
                ->nullable()
                ->constrained('administrators')
                ->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('referral_setting_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('referral_setting_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('revision');
            $table->json('before_snapshot');
            $table->json('after_snapshot');
            $table->foreignId('changed_by_administrator_id')
                ->nullable()
                ->constrained('administrators')
                ->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['referral_setting_id', 'revision']);
        });

        Schema::create('referral_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('account_id', 10)->unique();
            $table->string('code', 16)->unique();
            $table->timestamps();
        });

        Schema::create('account_signups', function (Blueprint $table): void {
            $table->id();
            $table->string('account_id', 10)->unique();
            $table->char('ip_hash', 64);
            $table->string('email_domain', 255);
            $table->char('email_hash', 64);
            $table->dateTime('registered_at');
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();

            $table->index('verified_at');
        });

        Schema::create('account_addresses', function (Blueprint $table): void {
            $table->id();
            $table->string('account_id', 10);
            $table->char('ip_hash', 64);
            $table->dateTime('last_seen_at');
            $table->timestamps();

            $table->unique(['account_id', 'ip_hash']);
            $table->index('ip_hash');
        });

        Schema::create('welcome_bonuses', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('account_id', 10)->unique();
            $table->char('ip_hash', 64);
            $table->string('status', 24);
            $table->string('waiting_for', 32)->nullable();
            $table->string('rejection_reason', 32)->nullable();
            $table->string('review_note', 255)->nullable();
            $table->unsignedBigInteger('credits')->nullable();
            $table->json('settings_snapshot')->nullable();
            $table->foreignId('wallet_transaction_id')
                ->nullable()
                ->constrained('wallet_transactions')
                ->noActionOnDelete();
            $table->foreignId('reviewed_by_administrator_id')
                ->nullable()
                ->constrained('administrators')
                ->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->timestamps();

            $table->index(['ip_hash', 'status']);
            $table->index(['status', 'id']);
        });

        Schema::create('referrals', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('invited_account_id', 10)->unique();
            $table->string('referrer_account_id', 10);
            $table->string('status', 24);
            $table->string('waiting_for', 32)->nullable();
            $table->string('rejection_reason', 32)->nullable();
            $table->string('review_note', 255)->nullable();
            $table->unsignedBigInteger('referrer_credits')->nullable();
            $table->unsignedBigInteger('invited_credits')->nullable();
            $table->json('settings_snapshot')->nullable();
            $table->foreignId('referrer_wallet_transaction_id')
                ->nullable()
                ->constrained('wallet_transactions')
                ->noActionOnDelete();
            $table->foreignId('invited_wallet_transaction_id')
                ->nullable()
                ->constrained('wallet_transactions')
                ->noActionOnDelete();
            $table->foreignId('reviewed_by_administrator_id')
                ->nullable()
                ->constrained('administrators')
                ->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->timestamps();

            $table->index(['referrer_account_id', 'status', 'approved_at'], 'referral_referrer_status_approved');
            $table->index(['status', 'id']);
            $table->index(['status', 'paid_at']);
        });
    }

    /**
     * Drops only the tables created by this migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('welcome_bonuses');
        Schema::dropIfExists('account_addresses');
        Schema::dropIfExists('account_signups');
        Schema::dropIfExists('referral_codes');
        Schema::dropIfExists('referral_setting_revisions');
        Schema::dropIfExists('referral_settings');
    }
};
