<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('availability')->nullable();
        });

        Schema::table('post_likes', function (Blueprint $table) {
            $table->string('reaction', 20)->default('like');
        });

        Schema::table('posts', function (Blueprint $table) {
            // A repost keeps showing as "content unavailable" when the original goes.
            $table->foreignId('shared_post_id')->nullable()->constrained('posts')->nullOnDelete();
            $table->boolean('is_repost')->default(false);
        });

        Schema::create('post_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('tag', 60)->index();
            $table->unique(['post_id', 'tag']);
        });

        Schema::create('saved_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('item_type', 20);
            $table->unsignedBigInteger('item_id');
            $table->timestamps();
            $table->unique(['user_id', 'item_type', 'item_id']);
        });

        Schema::create('profile_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('viewed_id')->constrained('users')->cascadeOnDelete();
            $table->date('viewed_on');
            $table->timestamps();
            $table->unique(['viewer_id', 'viewed_id', 'viewed_on']);
            $table->index(['viewed_id', 'viewed_on']);
        });

        Schema::create('skill_endorsements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['skill_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_endorsements');
        Schema::dropIfExists('profile_views');
        Schema::dropIfExists('saved_items');
        Schema::dropIfExists('post_tags');
        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shared_post_id');
            $table->dropColumn('is_repost');
        });
        Schema::table('post_likes', fn (Blueprint $table) => $table->dropColumn('reaction'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('availability'));
    }
};
