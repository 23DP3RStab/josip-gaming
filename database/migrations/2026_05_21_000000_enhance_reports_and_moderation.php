<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_permanently_banned')->default(false)->after('ban_reason');
            $table->timestamp('muted_until')->nullable()->after('is_permanently_banned');
            $table->text('mute_reason')->nullable()->after('muted_until');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->boolean('is_system')->default(false)->after('message_text');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->foreignId('report_conversation_id')
                ->nullable()
                ->after('conversation_id')
                ->constrained('conversations')
                ->nullOnDelete();
            $table->string('resolution_action')->nullable()->after('status');
            $table->text('resolution_note')->nullable()->after('resolution_action');
            $table->text('reporter_message')->nullable()->after('resolution_note');
            $table->foreignId('resolved_by')
                ->nullable()
                ->after('reporter_message')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('resolved_at')->nullable()->after('resolved_by');
            $table->timestamp('reporter_dismissed_at')->nullable()->after('resolved_at');
        });

        Schema::create('user_warnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('report_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'acknowledged_at'], 'user_warnings_unack_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_warnings');

        Schema::table('reports', function (Blueprint $table) {
            $table->dropForeign(['report_conversation_id']);
            $table->dropForeign(['resolved_by']);
            $table->dropColumn([
                'report_conversation_id',
                'resolution_action',
                'resolution_note',
                'reporter_message',
                'resolved_by',
                'resolved_at',
                'reporter_dismissed_at',
            ]);
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('is_system');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_permanently_banned', 'muted_until', 'mute_reason']);
        });
    }
};
