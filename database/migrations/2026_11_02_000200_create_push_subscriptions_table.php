<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Browser push subscriptions for the installable site (PWA), and a marker on
 * lessons so the "class starts in one hour" reminder goes out only once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->text('endpoint');
            $t->char('endpoint_hash', 64)->unique();
            $t->string('public_key');
            $t->string('auth_token');
            $t->string('content_encoding', 20)->default('aes128gcm');
            $t->string('user_agent')->nullable();
            $t->timestamp('last_sent_at')->nullable();
            $t->timestamps();
        });

        Schema::table('lessons', function (Blueprint $t) {
            $t->timestamp('reminder_sent_at')->nullable()->after('live_at');
        });
    }

    public function down(): void
    {
        Schema::table('lessons', fn (Blueprint $t) => $t->dropColumn('reminder_sent_at'));
        Schema::dropIfExists('push_subscriptions');
    }
};
