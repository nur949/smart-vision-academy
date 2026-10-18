<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Publications feedback (Oct 2026): richer book-details fields (back cover,
 * binding, audience, table of contents, curated related books), pre-order
 * support, a per-QR access level, and edition-dated corrections/updates.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $t) {
            if (! Schema::hasColumn('books', 'back_cover')) {
                $t->string('back_cover')->nullable()->after('cover');
            }
            if (! Schema::hasColumn('books', 'binding')) {
                $t->string('binding', 60)->nullable()->after('pages');
            }
            if (! Schema::hasColumn('books', 'audience')) {
                $t->string('audience')->nullable()->after('binding');
            }
            if (! Schema::hasColumn('books', 'toc')) {
                $t->text('toc')->nullable()->after('description');
            }
            if (! Schema::hasColumn('books', 'allow_preorder')) {
                $t->boolean('allow_preorder')->default(false)->after('stock');
            }
            if (! Schema::hasColumn('books', 'preorder_note')) {
                $t->string('preorder_note')->nullable()->after('allow_preorder');
            }
            if (! Schema::hasColumn('books', 'related_ids')) {
                $t->json('related_ids')->nullable()->after('highlights');
            }
        });

        Schema::table('qr_codes', function (Blueprint $t) {
            if (! Schema::hasColumn('qr_codes', 'access_level')) {
                $t->string('access_level', 20)->default('inherit')->after('is_active');
            }
        });

        if (! Schema::hasTable('book_corrections')) {
            Schema::create('book_corrections', function (Blueprint $t) {
                $t->id();
                $t->foreignId('book_id')->constrained()->cascadeOnDelete();
                $t->string('edition')->nullable();
                $t->string('title');
                $t->text('note')->nullable();
                $t->date('published_at')->nullable();
                $t->boolean('is_active')->default(true);
                $t->unsignedSmallInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('book_corrections');
        Schema::table('qr_codes', fn (Blueprint $t) => $t->dropColumn('access_level'));
        Schema::table('books', function (Blueprint $t) {
            $t->dropColumn(['back_cover', 'binding', 'audience', 'toc', 'allow_preorder', 'preorder_note', 'related_ids']);
        });
    }
};
