<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A question put to the colleagues of one profession / specialty.
        Schema::create('advice_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('profession')->nullable();
            $table->string('specialty', 120)->nullable();
            $table->string('title', 160);
            $table->text('body');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['profession', 'closed_at']);
        });

        // One private thread per colleague: thread_user_id is that colleague.
        Schema::create('advice_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advice_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('thread_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['advice_request_id', 'thread_user_id']);
        });

        Schema::create('replacements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('profession');
            $table->string('specialty', 120)->nullable();
            $table->string('city');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->text('details')->nullable();
            $table->timestamp('filled_at')->nullable();
            $table->timestamps();
            $table->index(['ends_on', 'filled_at']);
        });

        Schema::create('replacement_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('replacement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('message', 1000)->nullable();
            $table->timestamps();
            $table->unique(['replacement_id', 'user_id']);
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category', 30);
            $table->string('title', 160);
            $table->text('description');
            $table->unsignedInteger('price')->nullable();
            $table->string('city');
            $table->string('image_path')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['category', 'closed_at']);
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->date('on_duty_until')->nullable();
            $table->string('booking_url', 255)->nullable();
        });

        Schema::table('events', function (Blueprint $table) {
            // Set for a training session: attendance then gives a certificate.
            $table->decimal('training_hours', 4, 1)->nullable();
        });

        Schema::table('event_attendees', function (Blueprint $table) {
            $table->timestamp('attended_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('event_attendees', fn (Blueprint $table) => $table->dropColumn('attended_at'));
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('training_hours'));
        Schema::table('organizations', fn (Blueprint $table) => $table->dropColumn(['on_duty_until', 'booking_url']));
        Schema::dropIfExists('listings');
        Schema::dropIfExists('replacement_candidates');
        Schema::dropIfExists('replacements');
        Schema::dropIfExists('advice_replies');
        Schema::dropIfExists('advice_requests');
    }
};
