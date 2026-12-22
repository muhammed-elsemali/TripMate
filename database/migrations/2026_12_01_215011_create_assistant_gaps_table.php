<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Questions the assistant could not answer (fallback), so we know what to add.
 * PRIVACY: only the text, the language and the time. No user id, no IP address, no session.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_gaps', function (Blueprint $table) {
            $table->id();
            $table->string('text', 300);
            $table->string('locale', 5);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_gaps');
    }
};
