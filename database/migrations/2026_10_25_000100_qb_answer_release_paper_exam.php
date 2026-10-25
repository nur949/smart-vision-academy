<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('papers', function (Blueprint $table) {
            $table->decimal('exam_negative_mark', 6, 2)->nullable()->after('original_minutes');
            $table->unsignedSmallInteger('exam_max_attempts')->nullable()->after('exam_negative_mark');
            $table->unsignedSmallInteger('exam_duration_minutes')->nullable()->after('exam_max_attempts');
            $table->decimal('exam_pass_mark', 8, 2)->nullable()->after('exam_duration_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('papers', function (Blueprint $table) {
            $table->dropColumn(['exam_negative_mark', 'exam_max_attempts', 'exam_duration_minutes', 'exam_pass_mark']);
        });
    }
};
