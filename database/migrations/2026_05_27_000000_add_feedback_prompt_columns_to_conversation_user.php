<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_user', function (Blueprint $table) {
            $table->timestamp('feedback_prompt_dismissed_at')->nullable()->after('last_read_at');
            $table->timestamp('feedback_prompt_snoozed_until')->nullable()->after('feedback_prompt_dismissed_at');
            $table->index(['user_id', 'feedback_prompt_dismissed_at'], 'conversation_user_prompt_idx');
        });
    }

    public function down(): void
    {
        Schema::table('conversation_user', function (Blueprint $table) {
            $table->dropIndex('conversation_user_prompt_idx');
            $table->dropColumn(['feedback_prompt_dismissed_at', 'feedback_prompt_snoozed_until']);
        });
    }
};
