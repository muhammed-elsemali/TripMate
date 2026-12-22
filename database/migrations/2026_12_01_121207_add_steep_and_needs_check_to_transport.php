<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - reverse_minutes: when going back takes a different time (e.g. walking UP a hill is slower
 *   than walking down). NULL = same time both ways.
 *   links: minutes = from → to, reverse_minutes = to → from
 *   place_hubs: minutes = place → hub, reverse_minutes = hub → place
 *   place_links: minutes = from → to, reverse_minutes = to → from
 * - needs_check: this connection is LESS CERTAIN (timetable, pier, duration). Any plan that
 *   uses it shows "Check the timetable before you go".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('links', function (Blueprint $table) {
            $table->unsignedSmallInteger('reverse_minutes')->nullable()->after('minutes');
            $table->boolean('needs_check')->default(false)->after('bidirectional');
        });

        Schema::table('place_hubs', function (Blueprint $table) {
            $table->unsignedSmallInteger('reverse_minutes')->nullable()->after('minutes');
            $table->boolean('needs_check')->default(false)->after('fare_units');
        });

        Schema::table('place_links', function (Blueprint $table) {
            $table->unsignedSmallInteger('reverse_minutes')->nullable()->after('minutes');
        });
    }

    public function down(): void
    {
        Schema::table('links', fn (Blueprint $table) => $table->dropColumn(['reverse_minutes', 'needs_check']));
        Schema::table('place_hubs', fn (Blueprint $table) => $table->dropColumn(['reverse_minutes', 'needs_check']));
        Schema::table('place_links', fn (Blueprint $table) => $table->dropColumn('reverse_minutes'));
    }
};
