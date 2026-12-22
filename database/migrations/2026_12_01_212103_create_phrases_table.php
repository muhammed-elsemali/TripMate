<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Travel phrases: a Turkish sentence, its meaning in Arabic and English,
 * and an APPROXIMATE pronunciation written in Arabic letters and in simple English sounds.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phrases', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('category', 20)->index();   // App\Enums\PhraseCategory
            $table->unsignedSmallInteger('sort')->default(0);
            $table->string('text_tr');
            $table->string('text_ar');
            $table->string('text_en');
            $table->string('pronunciation_ar');
            $table->string('pronunciation_en');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phrases');
    }
};
