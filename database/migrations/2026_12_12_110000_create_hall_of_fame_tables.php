<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hall_of_fame_periods', function (Blueprint $table): void {
            $table->id();
            $table->date('date_from');
            $table->date('date_to');
            $table->timestamps();

            $table->index(['date_to', 'date_from']);
        });

        Schema::create('hall_of_fame_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hall_of_fame_period_id')
                ->constrained('hall_of_fame_periods')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('character_name', 10);
            $table->timestamps();

            $table->unique(['hall_of_fame_period_id', 'position']);
            $table->index('character_name');
        });

        Schema::create('hall_of_fame_revisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('hall_of_fame_period_id')->index();
            $table->string('action', 20);
            $table->json('before_snapshot')->nullable();
            $table->json('after_snapshot')->nullable();
            $table->foreignId('changed_by_administrator_id')
                ->nullable()
                ->constrained('administrators')
                ->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hall_of_fame_revisions');
        Schema::dropIfExists('hall_of_fame_entries');
        Schema::dropIfExists('hall_of_fame_periods');
    }
};
