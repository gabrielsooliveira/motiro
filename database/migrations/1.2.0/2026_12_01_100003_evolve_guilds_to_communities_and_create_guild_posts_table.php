<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guilds', function (Blueprint $table) {
            $table->string('tagline', 180)->nullable()->after('slug');
            $table->string('banner')->nullable()->after('logo');
            $table->string('institution')->nullable()->after('area_of_focus');
            $table->string('location')->nullable()->after('institution');
            $table->json('social_links')->nullable()->after('links');
            $table->boolean('is_public')->default(true)->after('is_looking_for_members');
        });

        Schema::table('guild_members', function (Blueprint $table) {
            $table->string('role', 32)->default('member')->change();
        });

        Schema::create('guild_posts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('guild_id');
            $table->uuid('author_id');
            $table->string('title');
            $table->string('slug');
            $table->string('excerpt', 300)->nullable();
            $table->longText('content');
            $table->string('cover_image')->nullable();
            $table->string('category', 32)->default('news'); // 'news', 'event', 'achievement', 'article'
            $table->timestamp('event_date')->nullable();
            $table->string('event_location')->nullable();
            $table->string('event_url')->nullable();
            $table->string('status', 32)->default('published'); // 'draft', 'published'
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['guild_id', 'slug']);
            $table->index(['guild_id', 'status', 'published_at']);
            $table->foreign('guild_id')->references('id')->on('guilds')->onDelete('cascade');
            $table->foreign('author_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guild_posts');

        Schema::table('guilds', function (Blueprint $table) {
            $table->dropColumn([
                'tagline',
                'banner',
                'institution',
                'location',
                'social_links',
                'is_public',
            ]);
        });
    }
};
