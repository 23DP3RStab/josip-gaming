<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->foreignId('reported_message_id')
                ->nullable()
                ->after('report_conversation_id')
                ->constrained('messages')
                ->nullOnDelete();
            $table->json('evidence_snapshot')->nullable()->after('details');
        });

        Schema::create('moderation_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('report_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->unsignedInteger('duration_hours')->nullable();
            $table->unsignedInteger('duration_days')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'moderation_actions_user_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_actions');

        Schema::table('reports', function (Blueprint $table) {
            $table->dropForeign(['reported_message_id']);
            $table->dropColumn(['reported_message_id', 'evidence_snapshot']);
        });
    }
};
