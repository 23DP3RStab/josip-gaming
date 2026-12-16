<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('giver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->tinyInteger('rating');
            $table->smallInteger('weight');
            $table->json('tags')->nullable();
            $table->string('comment', 300)->nullable();
            $table->timestamps();

            $table->unique(['giver_id', 'recipient_id', 'conversation_id'], 'user_feedback_unique_per_conv');
            $table->index(['giver_id', 'recipient_id', 'created_at'], 'user_feedback_cooldown_idx');
            $table->index(['recipient_id', 'rating'], 'user_feedback_recipient_rating_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_feedback');
    }
};
