<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_scales', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('title_bn')->nullable();
            $t->string('sector', 20)->default('govt');
            $t->string('grade', 60)->nullable();
            $t->unsignedInteger('basic_min')->nullable();
            $t->unsignedInteger('basic_max')->nullable();
            $t->string('pay_text')->nullable();
            $t->string('scale_reference')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();

            $t->index(['is_active', 'sector']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_scales');
    }
};
