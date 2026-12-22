<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Airports are hubs of type "airport" with their IATA code (IST, SAW).
 * They are start or end points only: never places, never stops in a plan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hubs', function (Blueprint $table) {
            $table->string('iata', 3)->nullable()->unique()->after('slug');
        });
    }

    public function down(): void
    {
        Schema::table('hubs', function (Blueprint $table) {
            $table->dropUnique(['iata']);
            $table->dropColumn('iata');
        });
    }
};
