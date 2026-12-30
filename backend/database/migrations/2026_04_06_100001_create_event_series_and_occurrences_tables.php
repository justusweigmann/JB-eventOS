<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_series', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id')->index();
            $table->string('recurrence_type', 20);
            $table->text('rrule')->nullable();
            $table->json('custom_dates')->nullable();
            $table->integer('slots_per_day')->default(1);
            $table->timestamp('series_starts_at');
            $table->timestamp('series_ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
        });

        Schema::table('event_occurrences', function (Blueprint $table) {
            $table->unsignedBigInteger('event_series_id')->nullable()->after('event_id')->index();
            $table->integer('capacity_override')->nullable();
            $table->decimal('price_override', 14, 2)->nullable();
            $table->json('metadata')->nullable();
            $table->integer('tickets_sold')->default(0);

            $table->foreign('event_series_id')->references('id')->on('event_series')->nullOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('event_occurrence_id')->nullable()->after('event_id')->index();
            $table->foreign('event_occurrence_id')->references('id')->on('event_occurrences')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['event_occurrence_id']);
            $table->dropColumn('event_occurrence_id');
        });

        Schema::table('event_occurrences', function (Blueprint $table) {
            $table->dropForeign(['event_series_id']);
            $table->dropColumn(['event_series_id', 'capacity_override', 'price_override', 'metadata', 'tickets_sold']);
        });

        Schema::dropIfExists('event_series');
    }
};
