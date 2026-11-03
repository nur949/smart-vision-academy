<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('papers', function (Blueprint $t) {
            $t->boolean('is_free')->default(false)->after('access');
        });

        // Free learners get a daily allowance of answers; the ids already counted today are not charged again.
        Schema::create('qb_daily_usage', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('day');
            $t->json('question_ids')->nullable();
            $t->unsignedSmallInteger('used')->default(0);
            $t->timestamps();
            $t->unique(['user_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qb_daily_usage');
        Schema::table('papers', function (Blueprint $t) {
            $t->dropColumn('is_free');
        });
    }
};
