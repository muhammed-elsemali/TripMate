<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A simplified transport graph of Istanbul, used by App\Services\RoutePlanner.
 *
 *  hubs        = stations and piers (the "dots" of the map)
 *  links       = a ride or a short walk between two hubs (the "lines" between dots)
 *  place_hubs  = how you get from a place to a nearby hub (usually walking)
 *  place_links = short walks directly between two places that are close together
 *
 * All minutes are APPROXIMATE. Money is stored only as relative "fare units", never in TL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hubs', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->string('name_tr');
            $table->string('name_en');
            $table->string('type', 20);           // App\Enums\HubType
            $table->decimal('lat', 9, 6);         // approximate
            $table->decimal('lng', 9, 6);
            $table->string('district', 20);       // App\Enums\Area value, or another district slug
            $table->timestamps();
        });

        Schema::create('links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_hub_id')->constrained('hubs')->cascadeOnDelete();
            $table->foreignId('to_hub_id')->constrained('hubs')->cascadeOnDelete();
            $table->string('mode', 20);                  // App\Enums\TransportMode
            $table->string('line_label', 60)->nullable(); // e.g. "T1", "M2", "Eminönü – Kadıköy ferry"
            $table->unsignedSmallInteger('minutes');     // approximate
            $table->decimal('fare_units', 4, 2)->default(0); // walk 0, normal ride 1, ferry 1.5
            $table->boolean('bidirectional')->default(true);
            $table->timestamps();

            $table->index(['from_hub_id', 'to_hub_id']);
        });

        Schema::create('place_hubs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('place_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hub_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 20)->default('walk');    // walk, or boat (Kız Kulesi)
            $table->unsignedSmallInteger('minutes');
            $table->decimal('fare_units', 4, 2)->default(0);
            $table->timestamps();

            $table->unique(['place_id', 'hub_id']);
        });

        Schema::create('place_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_place_id')->constrained('places')->cascadeOnDelete();
            $table->foreignId('to_place_id')->constrained('places')->cascadeOnDelete();
            $table->unsignedSmallInteger('minutes');   // walking minutes, computed from coordinates
            $table->timestamps();

            $table->unique(['from_place_id', 'to_place_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('place_links');
        Schema::dropIfExists('place_hubs');
        Schema::dropIfExists('links');
        Schema::dropIfExists('hubs');
    }
};
