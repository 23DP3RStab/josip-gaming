<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('reputation_score')->default(50)->index()->after('last_seen_at');
            $table->timestamp('report_banned_until')->nullable()->after('mute_reason');
            $table->text('report_ban_reason')->nullable()->after('report_banned_until');
        });

        Schema::create('reputation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('report_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 40);
            $table->smallInteger('delta');
            $table->unsignedTinyInteger('score_after');
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'reputation_events_user_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reputation_events');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['reputation_score']);
            $table->dropColumn(['reputation_score', 'report_banned_until', 'report_ban_reason']);
        });
    }
};
