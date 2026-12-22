<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Short guides for students, business travellers and visitors.
 * Every item names its source. Facts from an official page get verified_at; anything not confirmed
 * is left out or marked needs_check. Content lives in database/seeders/data/guides.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guides', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('audience', 20)->index();   // App\Enums\TravelerType: visitor / student / business
            $table->unsignedSmallInteger('sort')->default(0);
            foreach (['ar', 'tr', 'en'] as $locale) {
                $table->string("title_{$locale}");
                $table->text("summary_{$locale}");
            }
            $table->timestamps();
        });

        Schema::create('guide_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            foreach (['ar', 'tr', 'en'] as $locale) {
                $table->string("heading_{$locale}");
                $table->text("body_{$locale}");
            }
            $table->string('source_name')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->date('verified_at')->nullable();
            $table->boolean('needs_check')->default(false);
            $table->timestamps();
            $table->index(['guide_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_items');
        Schema::dropIfExists('guides');
    }
};
