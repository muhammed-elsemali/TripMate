<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Places in Istanbul (mosques, palaces, museums, markets, parks...).
 * Text columns exist three times: _ar (Arabic), _tr (Turkish), _en (English).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('places', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();             // used in the URL: /places/galata-kulesi
            $table->string('category', 20)->index();      // App\Enums\Category
            $table->string('area', 20)->index();          // App\Enums\Area (district)
            $table->decimal('lat', 9, 6);                  // approximate coordinates
            $table->decimal('lng', 9, 6);
            $table->string('price_level', 10);            // App\Enums\PriceLevel — never exact prices
            $table->unsignedSmallInteger('visit_minutes'); // approximate visit time
            $table->boolean('family_friendly')->default(false);
            $table->boolean('indoor')->default(false);
            $table->boolean('featured')->default(false);
            $table->timestamp('last_verified_at')->nullable(); // when a human last checked the facts

            foreach (['ar', 'tr', 'en'] as $locale) {
                $table->string("name_{$locale}");
                $table->string("summary_{$locale}", 300)->nullable();
                $table->text("description_{$locale}")->nullable();
                $table->text("tip_{$locale}")->nullable();
            }

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('places');
    }
};
