<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_members', function (Blueprint $t) {
            $t->string('slug', 200)->nullable()->unique()->after('name');
            $t->foreignId('user_id')->nullable()->after('slug')->constrained('users')->nullOnDelete();
            $t->string('subjects')->nullable()->after('qualification');
            $t->unsignedSmallInteger('experience_years')->nullable()->after('subjects');
            $t->text('about')->nullable()->after('bio');
            $t->json('expertise')->nullable()->after('about');
            $t->json('education')->nullable()->after('expertise');
            $t->json('experience')->nullable()->after('education');
            $t->json('achievements')->nullable()->after('experience');
            $t->string('facebook_url')->nullable();
            $t->string('linkedin_url')->nullable();
            $t->string('youtube_url')->nullable();
            $t->string('website_url')->nullable();
            $t->boolean('show_profile')->default(true)->after('is_active');
        });

        // Existing members get a stable URL now; Bangla names slug to nothing, so they get a short random one.
        $used = [];
        foreach (DB::table('team_members')->orderBy('id')->get(['id', 'name']) as $m) {
            $base = Str::slug($m->name) ?: 'teacher-'.Str::lower(Str::random(6));
            $slug = $base;
            for ($i = 2; isset($used[$slug]); $i++) {
                $slug = $base.'-'.$i;
            }
            $used[$slug] = true;
            DB::table('team_members')->where('id', $m->id)->update(['slug' => $slug]);
        }

        // Link faculty to their teacher account when exactly one instructor has the same name.
        foreach (DB::table('team_members')->where('group', 'faculty')->whereNull('user_id')->get(['id', 'name']) as $m) {
            $ids = DB::table('users')->where('role', 'instructor')->where('name', $m->name)->limit(2)->pluck('id');
            if ($ids->count() === 1 && ! DB::table('team_members')->where('user_id', $ids[0])->exists()) {
                DB::table('team_members')->where('id', $m->id)->update(['user_id' => $ids[0]]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('team_members', function (Blueprint $t) {
            $t->dropConstrainedForeignId('user_id');
            $t->dropUnique(['slug']);
            $t->dropColumn([
                'slug', 'subjects', 'experience_years', 'about', 'expertise', 'education', 'experience', 'achievements',
                'facebook_url', 'linkedin_url', 'youtube_url', 'website_url', 'show_profile',
            ]);
        });
    }
};
