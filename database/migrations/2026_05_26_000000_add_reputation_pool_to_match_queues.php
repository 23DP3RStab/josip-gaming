<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('match_queues', function (Blueprint $table) {
            $table->string('reputation_pool', 20)->default('standard')->after('lobby_size');
            $table->index('reputation_pool', 'match_queues_rep_pool_idx');
        });
    }

    public function down(): void
    {
        Schema::table('match_queues', function (Blueprint $table) {
            $table->dropIndex('match_queues_rep_pool_idx');
            $table->dropColumn('reputation_pool');
        });
    }
};
