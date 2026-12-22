<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saved trips ("My trips").
 *
 * plan  = a SNAPSHOT of the plan at the moment of saving (stops, times, legs, totals).
 *         Later changes to places or transport data do NOT change a saved trip.
 * query = the original choices (from, mood, time, pref, start, exclude), for "Plan again".
 * public_token = secret part of the share link /t/{token}. NULL when the trip is not shared.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('public_token', 64)->nullable()->unique();
            $table->boolean('is_shared')->default(false);
            $table->json('plan');
            $table->json('query');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
