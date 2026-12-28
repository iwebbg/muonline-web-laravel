<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates account polls, their options and one vote per game account.
     *
     * A vote stores only the account id and the time; nothing else about the player.
     */
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table): void {
            $table->id();
            $table->string('question_en', 255);
            $table->string('question_bg', 255)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('closed_at')->nullable();
            $table->string('requirement_type', 20)->default('level');
            $table->unsignedInteger('requirement_value')->default(1);
            $table->foreignId('created_by_administrator_id')->nullable()->constrained('administrators')->noActionOnDelete();
            $table->foreignId('updated_by_administrator_id')->nullable()->constrained('administrators')->noActionOnDelete();
            $table->timestamps();
            $table->index(['starts_at', 'ends_at']);
        });

        Schema::create('poll_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('label_en', 160);
            $table->string('label_bg', 160)->nullable();
            $table->timestamps();
            $table->unique(['poll_id', 'position']);
        });

        Schema::create('poll_votes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->noActionOnDelete();
            $table->foreignId('poll_option_id')->constrained()->noActionOnDelete();
            $table->string('account_id', 10);
            $table->timestamp('created_at')->nullable();
            $table->unique(['poll_id', 'account_id']);
            $table->index(['poll_id', 'poll_option_id']);
        });
    }

    /**
     * Removes the poll tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('poll_options');
        Schema::dropIfExists('polls');
    }
};
