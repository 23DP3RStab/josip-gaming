<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leader_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('source_conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->string('mood', 20)->default('casual');
            $table->string('language', 10)->default('en');
            $table->unsignedTinyInteger('lobby_size')->default(5);
            $table->boolean('mic_required')->default(false);
            $table->boolean('trusted_only')->default(false);
            $table->boolean('strict_rank')->default(false);
            $table->string('status', 20)->default('forming');
            $table->timestamps();

            $table->index('status', 'match_parties_status_idx');
        });

        Schema::create('match_party_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('party_id')->constrained('match_parties')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('game_account_id')->nullable()->constrained('game_accounts')->nullOnDelete();
            $table->string('invite_status', 20)->default('invited');
            $table->boolean('is_ready')->default(false);
            $table->timestamps();

            $table->unique(['party_id', 'user_id'], 'match_party_members_party_user_unique');
            $table->index(['user_id', 'invite_status'], 'match_party_members_user_status_idx');
        });

        Schema::table('match_queues', function (Blueprint $table) {
            $table->foreignId('party_id')->nullable()->after('user_id')->constrained('match_parties')->nullOnDelete();
            $table->boolean('strict_rank')->default(false)->after('reputation_pool');
            $table->index('party_id', 'match_queues_party_idx');
        });
    }

    public function down(): void
    {
        Schema::table('match_queues', function (Blueprint $table) {
            $table->dropIndex('match_queues_party_idx');
            $table->dropConstrainedForeignId('party_id');
            $table->dropColumn('strict_rank');
        });

        Schema::dropIfExists('match_party_members');
        Schema::dropIfExists('match_parties');
    }
};
