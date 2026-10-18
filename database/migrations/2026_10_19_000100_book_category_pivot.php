<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Publications feedback (Oct 2026): a book can appear in several categories while
 * keeping one product and stock record. Adds a book_category pivot and backfills
 * it from the existing primary category_id so nothing drops out of its category.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('book_category')) {
            Schema::create('book_category', function (Blueprint $t) {
                $t->foreignId('book_id')->constrained()->cascadeOnDelete();
                $t->foreignId('category_id')->constrained()->cascadeOnDelete();
                $t->primary(['book_id', 'category_id']);
            });
        }

        if (Schema::hasColumn('books', 'category_id')) {
            DB::table('books')->whereNotNull('category_id')->orderBy('id')->chunkById(200, function ($books) {
                $rows = [];
                foreach ($books as $b) {
                    $rows[] = ['book_id' => $b->id, 'category_id' => $b->category_id];
                }
                if ($rows) {
                    DB::table('book_category')->insertOrIgnore($rows);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('book_category');
    }
};
