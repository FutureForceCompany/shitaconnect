<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->default('image');
            $table->string('path');
            $table->string('name')->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        // The single image posts had until now becomes their first media.
        foreach (DB::table('posts')->whereNotNull('image_path')->get(['id', 'image_path']) as $post) {
            DB::table('post_media')->insert([
                'post_id' => $post->id, 'kind' => 'image', 'path' => $post->image_path,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('image_path'));

        Schema::table('comments', function (Blueprint $table) {
            $table->string('image_path')->nullable();
        });

        Schema::create('mentions', function (Blueprint $table) {
            $table->id();
            $table->string('mentionable_type', 20);
            $table->unsignedBigInteger('mentionable_id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['mentionable_type', 'mentionable_id', 'user_id']);
        });

        Schema::create('tag_follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tag', 60);
            $table->timestamps();
            $table->unique(['user_id', 'tag']);
        });

        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->unique()->constrained()->cascadeOnDelete();
            $table->dateTime('closes_at');
            $table->timestamps();
        });

        Schema::create('poll_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->string('label', 80);
            $table->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('poll_option_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['poll_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('poll_options');
        Schema::dropIfExists('polls');
        Schema::dropIfExists('tag_follows');
        Schema::dropIfExists('mentions');
        Schema::table('comments', fn (Blueprint $table) => $table->dropColumn('image_path'));
        Schema::table('posts', fn (Blueprint $table) => $table->string('image_path')->nullable());
        Schema::dropIfExists('post_media');
    }
};
