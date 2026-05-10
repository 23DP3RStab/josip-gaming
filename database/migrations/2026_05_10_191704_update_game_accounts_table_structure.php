<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        DB::table('game_accounts')->truncate();

        Schema::enableForeignKeyConstraints();

        Schema::table('game_accounts', function (Blueprint $table) {
            if (Schema::hasColumn('game_accounts', 'game_name')) {
                $table->dropColumn('game_name');
            }
            if (Schema::hasColumn('game_accounts', 'rank')) {
                $table->dropColumn('rank');
            }

            $table->foreignId('game_id')->after('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('rank_id')->after('game_id')->constrained()->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('game_accounts', function (Blueprint $table) {
            $table->dropForeign(['game_id']);
            $table->dropForeign(['rank_id']);
            $table->dropColumn(['game_id', 'rank_id']);

            $table->string('game_name')->after('user_id');
            $table->string('rank')->after('game_name');
        });
    }
};
