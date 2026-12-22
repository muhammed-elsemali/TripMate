<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin area:
 * - users.is_admin: false for everyone. Only `php artisan admin:make {email}` turns it on.
 * - admin_actions: a log of every change made in the admin (who, what, when).
 * - assistant_gaps.handled_at: when an admin marked an unanswered question as handled.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('locale');
        });

        Schema::create('admin_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30);              // create, update, delete, verify, handle…
            $table->string('subject_type', 30);        // place, phrase, gap…
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('summary', 200);
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
        });

        Schema::table('assistant_gaps', function (Blueprint $table) {
            $table->timestamp('handled_at')->nullable()->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('assistant_gaps', fn (Blueprint $table) => $table->dropColumn('handled_at'));
        Schema::dropIfExists('admin_actions');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};
