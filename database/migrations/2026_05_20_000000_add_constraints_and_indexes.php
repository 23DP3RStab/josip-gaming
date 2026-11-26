<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_user', function (Blueprint $table) {
            $table->unique(['conversation_id', 'user_id'], 'conversation_user_unique');
        });

        Schema::table('match_queues', function (Blueprint $table) {
            $table->unique('user_id', 'match_queues_user_unique');
            $table->index(
                ['game_id', 'rank_id', 'mood', 'language', 'lobby_size', 'mic_required'],
                'match_queues_lookup_idx'
            );
        });

        Schema::table('friendships', function (Blueprint $table) {
            $table->unique(['user_id', 'friend_id'], 'friendships_pair_unique');
            $table->index(['friend_id', 'status'], 'friendships_receiver_status_idx');
        });

        Schema::table('votes', function (Blueprint $table) {
            $table->unique(['conversation_id', 'user_id', 'type'], 'votes_unique');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->index(['conversation_id', 'created_at'], 'messages_conv_created_idx');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->index(['type', 'status', 'expires_at'], 'conversations_type_status_exp_idx');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'reports_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex('reports_status_created_idx');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex('conversations_type_status_exp_idx');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_conv_created_idx');
        });

        Schema::table('votes', function (Blueprint $table) {
            $table->dropUnique('votes_unique');
        });

        Schema::table('friendships', function (Blueprint $table) {
            $table->dropIndex('friendships_receiver_status_idx');
            $table->dropUnique('friendships_pair_unique');
        });

        Schema::table('match_queues', function (Blueprint $table) {
            $table->dropIndex('match_queues_lookup_idx');
            $table->dropUnique('match_queues_user_unique');
        });

        Schema::table('conversation_user', function (Blueprint $table) {
            $table->dropUnique('conversation_user_unique');
        });
    }
};
