<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the saved base and the traveller type to users.
 * - base: the user's base (hotel area, dorm, university, office) as a code: "place:ayasofya" or "hub:taksim".
 *   Stored as a code (not a foreign key) because it can point to a place OR a station. If that place is
 *   deleted later, the code simply stops resolving and the app behaves as if no base was set.
 * - traveler_type: visitor / student / business. Only changes defaults and the order on Home.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('base', 130)->nullable()->after('locale');
            $table->string('traveler_type', 20)->nullable()->after('base');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['base', 'traveler_type']);
        });
    }
};
